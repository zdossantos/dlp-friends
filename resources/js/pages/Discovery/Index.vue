<script setup lang="ts">
import type { PendingVisit } from '@inertiajs/core';
import { Head, Link, router, setLayoutProps } from '@inertiajs/vue3';
import { History, SlidersHorizontal } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import SwipeCard from '@/components/discovery/SwipeCard.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { useMemberRealtimeContext } from '@/composables/useMemberRealtimeNotifications';
import { useTranslations } from '@/composables/useTranslations';
import { edit as editAccount } from '@/routes/account';
import { swipe } from '@/routes/discovery';
import { index as passedProfiles } from '@/routes/discovery/passed';
import { show as showProfile } from '@/routes/member-profile';
import { show as showMember } from '@/routes/members';
import type { DiscoveryMatch, DiscoveryProfile, SwipeDecision } from '@/types';

const props = defineProps<{
    suggestions?: DiscoveryProfile[];
    match: DiscoveryMatch | null;
}>();
const { t } = useTranslations();
const { presentMatch } = useMemberRealtimeContext();
setLayoutProps({
    breadcrumbs: [
        { title: t('discovery.navigation'), href: { url: '/discover' } },
    ],
});

// Fresh visits defer suggestions; a mounted page with cards is a history snapshot.
const restoringHistory = ref(props.suggestions !== undefined);

const optimisticSuggestions = ref<DiscoveryProfile[]>([
    ...(props.suggestions ?? []),
]);
const dismissedProfileIds = ref<Set<number>>(new Set());
const displayedSuggestions = computed(() =>
    optimisticSuggestions.value
        .filter(
            (suggestion) => !dismissedProfileIds.value.has(suggestion.userId),
        )
        .sort((left, right) => Number(right.isAdmin) - Number(left.isAdmin)),
);
const activeSuggestion = computed(() => displayedSuggestions.value[0]);

const errorMessage = ref<string | null>(null);
const retryAttempt = ref<{
    targetUserId: number;
    decision: SwipeDecision;
} | null>(null);
const pendingProfiles = ref<Map<number, DiscoveryProfile>>(new Map());
const sendingDecision = ref(false);
const decisionQueue: Array<{
    targetUserId: number;
    decision: SwipeDecision;
}> = [];
const exitingCards = ref<
    Array<{
        id: number;
        profile: DiscoveryProfile;
        decision: SwipeDecision;
    }>
>([]);
let pendingNavigation: PendingVisit | null = null;
const stopNavigationGuard = router.on('before', (event) => {
    if (sendingDecision.value && !event.detail.visit.async) {
        pendingNavigation = event.detail.visit;

        return false;
    }
});

onMounted(() => {
    if (restoringHistory.value) {
        refreshSuggestions();
    }
});

let exitingCardSequence = 0;
const exitingCardTimers = new Set<number>();

watch(
    () => props.match,
    (match) => {
        if (match === null) {
            return;
        }

        presentMatch({
            match_id: match.id,
            conversation_id: match.conversationId,
            member: match.member,
        });
    },
    { immediate: true },
);

watch(
    () => props.suggestions,
    (suggestions) => {
        if (suggestions === undefined || sendingDecision.value) {
            return;
        }

        reconcileSuggestions(suggestions);

        if (
            retryAttempt.value !== null &&
            !suggestions.some(
                (profile) =>
                    profile.userId === retryAttempt.value?.targetUserId,
            )
        ) {
            retryAttempt.value = null;
            errorMessage.value = null;
        }
    },
);

function reconcileSuggestions(suggestions: DiscoveryProfile[]): void {
    const available = new Map(
        suggestions.map((profile) => [profile.userId, profile]),
    );
    const retained = optimisticSuggestions.value.flatMap((profile) => {
        const updated = available.get(profile.userId);
        available.delete(profile.userId);

        return updated && !dismissedProfileIds.value.has(profile.userId)
            ? [updated]
            : pendingProfiles.value.has(profile.userId) && updated
              ? [updated]
              : [];
    });
    optimisticSuggestions.value = [
        ...retained,
        ...[...available.values()].filter(
            (profile) => !dismissedProfileIds.value.has(profile.userId),
        ),
    ];

    // A queued decision can become unavailable before its request is sent.
    for (let index = decisionQueue.length - 1; index >= 0; index--) {
        const targetUserId = decisionQueue[index].targetUserId;

        if (!suggestions.some((profile) => profile.userId === targetUserId)) {
            decisionQueue.splice(index, 1);
            pendingProfiles.value.delete(targetUserId);
        }
    }
}

function restorePendingProfile(targetUserId: number): void {
    const profile = pendingProfiles.value.get(targetUserId) ?? null;

    if (
        profile !== null &&
        !optimisticSuggestions.value.some(
            (suggestion) => suggestion.userId === profile.userId,
        )
    ) {
        optimisticSuggestions.value.unshift(profile);
    }

    pendingProfiles.value.delete(targetUserId);
    pendingProfiles.value = new Map(pendingProfiles.value);
    const nextDismissed = new Set(dismissedProfileIds.value);
    nextDismissed.delete(targetUserId);
    dismissedProfileIds.value = nextDismissed;
}

function showExitingCard(
    profile: DiscoveryProfile,
    decision: SwipeDecision,
): void {
    const id = ++exitingCardSequence;
    exitingCards.value.push({ id, profile, decision });
    const timer = window.setTimeout(() => {
        exitingCards.value = exitingCards.value.filter(
            (card) => card.id !== id,
        );
        exitingCardTimers.delete(timer);
    }, 480);
    exitingCardTimers.add(timer);
}

function submit(decision: SwipeDecision, targetUserId?: number): void {
    const resolvedTargetUserId = targetUserId ?? activeSuggestion.value?.userId;

    if (resolvedTargetUserId === undefined) {
        return;
    }

    const profile = optimisticSuggestions.value.find(
        (suggestion) => suggestion.userId === resolvedTargetUserId,
    );

    if (!profile || dismissedProfileIds.value.has(resolvedTargetUserId)) {
        return;
    }

    retryAttempt.value = null;
    errorMessage.value = null;
    pendingProfiles.value.set(resolvedTargetUserId, profile);
    pendingProfiles.value = new Map(pendingProfiles.value);
    dismissedProfileIds.value = new Set([
        ...dismissedProfileIds.value,
        resolvedTargetUserId,
    ]);
    showExitingCard(profile, decision);
    decisionQueue.push({ targetUserId: resolvedTargetUserId, decision });
    sendNextDecision();
}

function failDecision(
    targetUserId: number,
    decision: SwipeDecision,
    message: string,
): void {
    pendingNavigation = null;
    restorePendingProfile(targetUserId);

    for (const queued of decisionQueue.splice(0)) {
        restorePendingProfile(queued.targetUserId);
    }

    retryAttempt.value = { targetUserId, decision };
    errorMessage.value = message;
}

function sendNextDecision(): void {
    if (sendingDecision.value || decisionQueue.length === 0) {
        return;
    }

    const { targetUserId, decision } = decisionQueue.shift()!;
    sendingDecision.value = true;
    const queue = optimisticSuggestions.value
        .filter(
            (profile) =>
                profile.userId !== targetUserId &&
                (!dismissedProfileIds.value.has(profile.userId) ||
                    pendingProfiles.value.has(profile.userId)),
        )
        .map((profile) => profile.userId);

    router.post(
        swipe(targetUserId).url,
        { decision, queue },
        {
            only: ['suggestions', 'match'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
            async: true,
            showProgress: false,
            onSuccess: (page) => {
                pendingProfiles.value.delete(targetUserId);
                pendingProfiles.value = new Map(pendingProfiles.value);
                reconcileSuggestions(
                    (page.props.suggestions ?? []) as DiscoveryProfile[],
                );
            },
            onError: (errors) => {
                failDecision(
                    targetUserId,
                    decision,
                    String(
                        errors.decision ??
                            errors.target ??
                            t('discovery.page.generic_error'),
                    ),
                );
            },
            onHttpException: () => {
                failDecision(
                    targetUserId,
                    decision,
                    t('discovery.page.server_error'),
                );

                return false;
            },
            onNetworkError: () => {
                failDecision(
                    targetUserId,
                    decision,
                    t('discovery.page.network_error'),
                );

                return false;
            },
            onCancel: () => {
                failDecision(
                    targetUserId,
                    decision,
                    t('discovery.page.network_error'),
                );
            },
            onFinish: () => {
                sendingDecision.value = false;
                sendNextDecision();

                if (!sendingDecision.value && pendingNavigation !== null) {
                    const visit = pendingNavigation;
                    pendingNavigation = null;
                    router.visit(visit.url, visit);
                }
            },
        },
    );
}

onBeforeUnmount(() => {
    stopNavigationGuard();
    exitingCardTimers.forEach((timer) => window.clearTimeout(timer));
});

function refreshSuggestions(): void {
    errorMessage.value = null;
    const failRefresh = (): false => {
        errorMessage.value = t('discovery.passed.network_error');

        return false;
    };
    router.reload({
        only: ['suggestions'],
        onSuccess: () => (restoringHistory.value = false),
        onError: failRefresh,
        onHttpException: failRefresh,
        onNetworkError: failRefresh,
        onCancel: failRefresh,
    });
}

function retry(): void {
    if (restoringHistory.value) {
        refreshSuggestions();
    } else if (retryAttempt.value) {
        submit(retryAttempt.value.decision, retryAttempt.value.targetUserId);
    }
}
</script>

<template>
    <Head :title="t('discovery.page.title')" />

    <main
        data-test="discovery-page"
        class="mx-auto flex h-full min-h-0 w-full max-w-md flex-1 flex-col gap-3 overflow-visible px-4 pt-[max(0.75rem,env(safe-area-inset-top))] pb-4 sm:px-6 sm:pt-6"
    >
        <section class="shrink-0 space-y-0.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">
                    {{ t('discovery.page.title') }}
                </h1>
                <div class="flex gap-2">
                    <Button
                        as-child
                        variant="outline"
                        size="icon"
                        class="size-11 shrink-0 rounded-full text-primary"
                    >
                        <Link
                            :href="`${editAccount.url()}#discovery-preferences-title`"
                            :aria-label="t('account.settings.discovery.title')"
                            :title="t('account.settings.discovery.title')"
                        >
                            <SlidersHorizontal
                                class="size-5"
                                aria-hidden="true"
                            />
                        </Link>
                    </Button>
                    <Button
                        as-child
                        variant="outline"
                        size="icon"
                        class="size-11 shrink-0 rounded-full text-primary"
                    >
                        <Link
                            :href="passedProfiles()"
                            :aria-label="t('discovery.passed.title')"
                            :title="t('discovery.passed.title')"
                        >
                            <History class="size-5" aria-hidden="true" />
                        </Link>
                    </Button>
                </div>
            </div>
            <p class="text-sm leading-5 text-muted-foreground">
                {{ t('discovery.page.description') }}
            </p>
        </section>

        <Alert
            v-if="errorMessage"
            variant="destructive"
            aria-live="assertive"
            class="w-full"
        >
            <AlertTitle>{{
                t(
                    restoringHistory
                        ? 'discovery.page.load_error_title'
                        : 'discovery.page.error_title',
                )
            }}</AlertTitle>
            <AlertDescription class="space-y-3">
                <p>{{ errorMessage }}</p>
                <Button
                    type="button"
                    variant="outline"
                    :aria-label="t('discovery.page.retry')"
                    @click="retry"
                >
                    {{ t('discovery.page.retry') }}
                </Button>
            </AlertDescription>
        </Alert>

        <section
            v-if="
                restoringHistory ||
                suggestions === undefined ||
                (displayedSuggestions.length === 0 && sendingDecision)
            "
            v-show="!errorMessage"
            class="grid w-full max-w-md gap-4"
            aria-busy="true"
        >
            <p class="text-sm font-medium text-muted-foreground">
                {{ t('discovery.page.loading') }}
            </p>
            <Skeleton class="h-12 w-32" />
            <Skeleton class="h-64 w-full" />
            <Skeleton class="h-10 w-full" />
        </section>

        <Card
            v-else-if="
                displayedSuggestions.length === 0 && exitingCards.length === 0
            "
            class="w-full rounded-3xl"
        >
            <CardHeader>
                <CardTitle>
                    {{ t('discovery.page.empty_title') }}
                </CardTitle>
                <CardDescription>
                    {{ t('discovery.page.empty_description') }}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <Button as-child variant="outline">
                    <Link :href="showProfile()">{{
                        t('discovery.page.profile')
                    }}</Link>
                </Button>
            </CardContent>
        </Card>

        <section
            v-else
            class="relative min-h-0 w-full flex-1 overflow-x-clip pb-3"
            :aria-label="t('discovery.page.profiles_label')"
        >
            <div
                v-for="card in exitingCards"
                :key="`exiting-${card.id}`"
                class="pointer-events-none absolute inset-x-0 top-0 bottom-3 z-50 flex w-full justify-center"
                aria-hidden="true"
            >
                <SwipeCard
                    :profile="card.profile"
                    :locked="false"
                    preview
                    :forced-decision="card.decision"
                />
            </div>
            <div
                v-for="(profile, index) in displayedSuggestions"
                :key="profile.userId"
                data-test="discovery-card-stack-item"
                :data-profile-user-id="profile.userId"
                class="absolute inset-x-0 top-0 bottom-3 flex w-full justify-center transition-transform duration-300 ease-out motion-reduce:duration-0"
                :class="index === 0 ? undefined : 'pointer-events-none'"
                :style="{
                    zIndex: displayedSuggestions.length - index,
                    transform:
                        index === 0
                            ? undefined
                            : `translateY(${index * 8}px) scale(${1 - index * 0.015})`,
                }"
                :aria-hidden="index > 0 ? 'true' : undefined"
                :inert="index > 0"
            >
                <SwipeCard
                    :profile="profile"
                    :locked="index > 0"
                    :preview="index > 0"
                    :public-profile-href="showMember(profile.userId).url"
                    @like="index === 0 && submit('like', profile.userId)"
                    @pass="index === 0 && submit('pass', profile.userId)"
                    @open="
                        index === 0 &&
                        router.visit(showMember(profile.userId).url)
                    "
                />
            </div>
        </section>
    </main>
</template>
