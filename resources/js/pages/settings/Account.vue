<script setup lang="ts">
import { Form, Head, Link, setLayoutProps, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AccountController from '@/actions/App/Http/Controllers/Settings/AccountController';
import DeleteUser from '@/components/DeleteUser.vue';
import DiscoveryPreferencesForm from '@/components/DiscoveryPreferencesForm.vue';
import InputError from '@/components/InputError.vue';
import LocaleSwitcher from '@/components/LocaleSwitcher.vue';
import SettingsSection from '@/components/settings/SettingsSection.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Switch } from '@/components/ui/switch';
import UserDataExport from '@/components/UserDataExport.vue';
import { useTranslations } from '@/composables/useTranslations';
import { edit } from '@/routes/account';
import { send } from '@/routes/verification';
import type { DiscoveryPreferences } from '@/types';

const page = usePage<{
    mustVerifyEmail: boolean;
    discoveryPreferences: DiscoveryPreferences | null;
    isCastMember: boolean;
}>();
const user = computed(() => page.props.auth.user);
const { t } = useTranslations();
setLayoutProps({
    breadcrumbs: [{ title: t('account.settings.account'), href: edit() }],
});
</script>

<template>
    <Head :title="t('account.settings.account_page_title')" />
    <div class="space-y-4">
        <SettingsSection
            :title="t('account.settings.account')"
            :description="t('account.settings.account_description')"
        >
            <Form
                v-bind="AccountController.update.form()"
                class="space-y-6"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label for="email">{{ t('account.fields.email') }}</Label>
                    <Input
                        id="email"
                        type="email"
                        name="email"
                        :default-value="user.email"
                        required
                        autocomplete="email"
                    />
                    <InputError :message="errors.email" />
                </div>
                <div
                    v-if="page.props.mustVerifyEmail && !user.email_verified_at"
                    class="text-sm text-muted-foreground"
                >
                    {{ t('account.settings.email_unverified') }}
                    <Link
                        :href="send()"
                        as="button"
                        class="font-medium text-primary underline underline-offset-4"
                    >
                        {{ t('account.settings.resend_verification') }}
                    </Link>
                </div>
                <div
                    v-if="user.roles.some((role) => role.name === 'user')"
                    class="border-t border-border/70 pt-5"
                >
                    <p class="font-medium">
                        {{ t('account.settings.presence_title') }}
                    </p>
                    <p class="mt-1 text-sm text-muted-foreground">
                        {{ t('account.settings.presence_description') }}
                    </p>
                    <label class="mt-4 flex items-start gap-3 text-sm">
                        <input type="hidden" name="show_presence" value="0" />
                        <Switch
                            name="show_presence"
                            value="1"
                            :default-value="user.show_presence"
                            class="mt-0.5"
                        />
                        <span>{{ t('account.settings.presence_label') }}</span>
                    </label>
                </div>
                <Button
                    :disabled="processing"
                    :aria-busy="processing ? 'true' : undefined"
                    data-test="update-account-button"
                >
                    <Spinner v-if="processing" />
                    {{ t('account.settings.save') }}
                </Button>
            </Form>
        </SettingsSection>
        <SettingsSection :title="t('common.locale.label')">
            <LocaleSwitcher />
        </SettingsSection>
        <DiscoveryPreferencesForm
            v-if="page.props.discoveryPreferences"
            :preferences="page.props.discoveryPreferences"
            :is-cast-member="page.props.isCastMember"
        />
        <UserDataExport />
        <DeleteUser />
    </div>
</template>
