<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import DiscoveryPreferenceController from '@/actions/App/Http/Controllers/Settings/DiscoveryPreferenceController';
import DiscoveryPreferenceFields from '@/components/discovery/DiscoveryPreferenceFields.vue';
import SettingsSection from '@/components/settings/SettingsSection.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useTranslations } from '@/composables/useTranslations';
import type { DiscoveryPreferences } from '@/types';

const props = defineProps<{
    preferences: DiscoveryPreferences;
    isCastMember: boolean;
}>();
const { t } = useTranslations();
const form = useForm({ ...props.preferences });

function submit() {
    form.transform(({ cast_members_only, ...preferences }) =>
        props.isCastMember
            ? { ...preferences, cast_members_only }
            : preferences,
    ).patch(DiscoveryPreferenceController.update().url, {
        preserveScroll: true,
    });
}
</script>

<template>
    <SettingsSection
        heading-id="discovery-preferences-title"
        :title="t('account.settings.discovery.title')"
        :description="t('account.settings.discovery.description')"
    >
        <form class="space-y-6" @submit.prevent="submit">
            <DiscoveryPreferenceFields
                :model-value="form"
                :is-cast-member="isCastMember"
                :disabled="form.processing"
                :errors="form.errors"
            />
            <Button
                :disabled="form.processing"
                :aria-busy="form.processing"
                data-test="save-discovery-preferences"
            >
                <Spinner v-if="form.processing" />
                {{ t('account.settings.discovery.save') }}
            </Button>
        </form>
    </SettingsSection>
</template>
