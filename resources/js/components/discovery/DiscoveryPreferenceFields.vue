<script setup lang="ts">
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Slider } from '@/components/ui/slider';
import { useTranslations } from '@/composables/useTranslations';
import type { DiscoveryPreferences } from '@/types';

withDefaults(
    defineProps<{
        isCastMember: boolean;
        disabled?: boolean;
        errors?: Record<string, string>;
        errorPrefix?: string;
    }>(),
    { errorPrefix: '' },
);

const preferences = defineModel<DiscoveryPreferences>({ required: true });
const { t } = useTranslations();
const ageRange = computed(() => [
    preferences.value.min_age,
    preferences.value.max_age,
]);

function updateAgeRange(values: number[] | undefined) {
    if (values?.length === 2) {
        [preferences.value.min_age, preferences.value.max_age] = values;
    }
}
</script>

<template>
    <fieldset class="space-y-5" :disabled="disabled">
        <div v-if="isCastMember" class="grid gap-2">
            <div class="flex items-start gap-3">
                <Checkbox
                    id="cast_members_only"
                    v-model="preferences.cast_members_only"
                    class="mt-0.5"
                    :disabled="disabled"
                    aria-describedby="discovery-cast-help"
                    :aria-invalid="
                        !!errors?.[errorPrefix + 'cast_members_only']
                    "
                />
                <Label for="cast_members_only" class="leading-5">{{
                    t('account.settings.discovery.cast_members_only')
                }}</Label>
            </div>
            <p id="discovery-cast-help" class="text-sm text-muted-foreground">
                {{ t('account.settings.discovery.cast_members_help') }}
            </p>
            <InputError
                :message="errors?.[errorPrefix + 'cast_members_only']"
            />
        </div>
        <fieldset class="grid min-w-0 gap-2">
            <legend class="text-sm font-medium">
                {{ t('account.settings.discovery.age_range') }}
            </legend>
            <p id="discovery-age-help" class="text-sm text-muted-foreground">
                {{ t('account.settings.discovery.age_help') }}
            </p>
            <output
                class="text-lg font-semibold tabular-nums"
                aria-live="polite"
            >
                {{
                    t('account.settings.discovery.age_value', {
                        min: preferences.min_age,
                        max: preferences.max_age,
                    })
                }}
            </output>
            <Slider
                id="discovery-age-range"
                :model-value="ageRange"
                :min="18"
                :max="120"
                :step="1"
                :disabled="disabled"
                :thumb-labels="[
                    t('account.settings.discovery.min_age'),
                    t('account.settings.discovery.max_age'),
                ]"
                aria-describedby="discovery-age-help"
                @update:model-value="updateAgeRange"
            />
            <InputError :message="errors?.[errorPrefix + 'min_age']" />
            <InputError :message="errors?.[errorPrefix + 'max_age']" />
        </fieldset>
        <div class="grid gap-2">
            <Label for="min_common_interests">{{
                t('account.settings.discovery.min_common_interests')
            }}</Label>
            <Input
                id="min_common_interests"
                v-model="preferences.min_common_interests"
                :name="errorPrefix ? undefined : 'min_common_interests'"
                type="number"
                class="max-w-28 tabular-nums"
                min="0"
                max="100"
                step="1"
                required
                :disabled="disabled"
                aria-describedby="discovery-common-help"
                :aria-invalid="!!errors?.[errorPrefix + 'min_common_interests']"
            />
            <p id="discovery-common-help" class="text-sm text-muted-foreground">
                {{ t('account.settings.discovery.common_help') }}
            </p>
            <InputError
                :message="errors?.[errorPrefix + 'min_common_interests']"
            />
        </div>
    </fieldset>
</template>
