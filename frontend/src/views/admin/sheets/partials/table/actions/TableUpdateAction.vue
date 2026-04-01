<template>
    <div>
        <a-action-button @click="visible = true" icon="solar:pen-bold-duotone" intent="warning"></a-action-button>

        <a-popup :visible="visible" @cancel="onCancel">
            <div
                class="tw-mx-auto tw-w-[95%] md:tw-max-w-[800px] tw-overflow-hidden tw-h-fit dark:tw-bg-gray-900 tw-bg-white tw-border tw-border-solid dark:tw-border-gray-400 tw-border-gray-300 tw-shadow-md tw-my-5 tw-rounded">
                <div
                    class="tw-p-4 tw-text-lg tw-border-b tw-border-solid tw-font-medium tw-flex dark:tw-text-gray-700 tw-text-gray-500 tw-items-center tw-gap-4 dark:tw-bg-gray-100 tw-bg-gray-50">
                    {{ $t("common.update-google-sheet") }}
                </div>

                <div class="tw-p-5 tw-bg-white">
                    <div class="tw-grid tw-grid-cols-12 tw-gap-x-4 tw-gap-y-0">
                        <div class="tw-col-span-12 md:tw-col-span-12">
                            <FormVueSelect :searchable="false" v-model="sheet.marketer_id" max-height="200" option-label="name" :options="[{name: $t('common.not-selected'), id: null}, ...marketers]" option-value="id"
                                :label="$t('fields.marketer_id')" :error="errors.marketer_id &&
                                    $t('errors.' + errors.marketer_id, {
                                        field: $t('fields.marketer_id'),
                                    })
                                    ">
                                <template v-slot:option="{ option }">
                                    <p class="tw-p-2 tw-rounded tw-text-xs tw-px-4">{{
                                        option.name }}</p>
                                </template>
                            </FormVueSelect>
                        </div>

                        <div class="tw-col-span-12 md:tw-col-span-12">
                            <FormField v-model="sheet.name" :label="$t('fields.name')" type="text" :error="errors.name &&
                                $t('errors.' + errors.name, {
                                    field: $t('fields.name'),
                                })
                                " />
                        </div>

                        <div class="tw-col-span-12 md:tw-col-span-12">
                            <FormField v-model="sheet.sheet_id" :label="$t('fields.sheet_id')" type="text" :error="errors.sheet_id &&
                                $t('errors.' + errors.sheet_id, {
                                    field: $t('fields.sheet_id'),
                                })
                                " />
                        </div>

                        <div class="tw-col-span-12 md:tw-col-span-12">
                            <FormField v-model="sheet.sheet_name" :label="$t('fields.sheet_name')" type="text" :error="errors.sheet_name &&
                                $t('errors.' + errors.sheet_name, {
                                    field: $t('fields.sheet_name'),
                                })
                                " />
                        </div>

                        <div v-if="false" class="tw-col-span-12 md:tw-col-span-12">
                            <FormField v-model="sheet.is_active" :label="$t('fields.is_active')" type="text" :error="errors.is_active &&
                                $t('errors.' + errors.is_active, {
                                    field: $t('fields.is_active'),
                                })
                                " />
                        </div>
                    </div>
                </div>

                <div
                    class="tw-p-4 tw-text-lg tw-border-t tw-justify-end tw-border-solid tw-font-medium tw-flex dark:tw-text-gray-700 tw-text-gray-500 tw-items-center tw-gap-4 dark:tw-bg-gray-100 tw-bg-gray-50">
                    <a-button :disabled="loading" @click="onCancel" class="tw-min-w-[120px]"
                        intent="simple">{{
                            $t("buttons.cancel") }}</a-button>
                    <a-button :disabled="loading" :loading="loading" @click="onUpdate"
                        class="tw-min-w-[120px]">{{
                            $t("buttons.update") }}</a-button>
                </div>
            </div>
        </a-popup>
    </div>
</template>

<script setup>
import { ref, defineProps, watch, inject } from "vue";
import FormField from "@/components/form/FormField";
import FormVueSelect from "@/components/form/FormVueSelect";
import { update } from "@/api/sheets";
import useAlert from "@/composables/useAlert";
import { useI18n } from "vue-i18n";

const onUpdated = inject('onUpdated')
const i18n = useI18n()

const props = defineProps({ sheet: { required: true } });
const visible = ref(false);
const loading = ref(false);
const sheet = ref({});
const errors = ref({});
const marketers = inject('marketers');

watch(() => visible.value, () => {
    sheet.value = structuredClone(props.sheet);
    errors.value = {};
});

const onCancel = () => {
    sheet.value = {};
    visible.value = false;
};

const onUpdate = async () => {
    loading.value = true;
    return await update(sheet.value.id, sheet.value)
        .then(
            r => {
                if (r.data.code == 'SUCCESS') {
                    console.log(r.data.data);
                    useAlert(i18n.t('messages.updated-successfully', { field: i18n.t('fields.sheet') }));
                    onUpdated(sheet.value.id, r.data.data);
                    onCancel();
                }
            },
            error => {
                if (error.response.status == 422) {
                    for (let e in error.response.data.errors) {
                        errors.value[e] = error.response.data.errors[e][0];
                    }
                }
            }
        )
        .finally(
            () => loading.value = false
        )
};
</script>

<style></style>
