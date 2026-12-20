<template>
    <el-dialog :model-value="modelValue" :title="t('users.changePassword')" width="420px" @closed="reset" @update:model-value="emit('update:modelValue', $event)">
        <el-form ref="formRef" :model="form" :rules="rules" label-position="top">
            <el-form-item :error="fieldError('password')" :label="t('users.form.password')" prop="password">
                <el-input v-model="form.password" show-password type="password" autocomplete="new-password" />
            </el-form-item>
            <el-form-item :error="fieldError('password_confirmation')" :label="t('users.form.passwordConfirmation')" prop="password_confirmation">
                <el-input v-model="form.password_confirmation" show-password type="password" autocomplete="new-password" />
            </el-form-item>
        </el-form>

        <template #footer>
            <el-button :disabled="loading" @click="emit('update:modelValue', false)">{{ t('common.cancel') }}</el-button>
            <el-button :loading="loading" type="primary" @click="submit">{{ t('common.save') }}</el-button>
        </template>
    </el-dialog>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { ElMessage } from 'element-plus';
import { useI18n } from 'vue-i18n';
import * as userService from '../../../../services/userService';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    user: { type: Object, default: null },
});

const emit = defineEmits(['update:modelValue', 'saved']);
const { t } = useI18n();
const formRef = ref(null);
const loading = ref(false);
const serverErrors = ref({});
const form = reactive({
    password: '',
    password_confirmation: '',
});
const rules = computed(() => ({
    password: [{ required: true, message: t('validation.passwordRequired'), trigger: 'blur' }],
    password_confirmation: [{ required: true, message: t('validation.passwordRequired'), trigger: 'blur' }],
}));

function fieldError(field) {
    return serverErrors.value[field]?.[0] || '';
}

function reset() {
    form.password = '';
    form.password_confirmation = '';
    serverErrors.value = {};
    formRef.value?.clearValidate();
}

async function submit() {
    await formRef.value.validate();
    loading.value = true;
    serverErrors.value = {};

    try {
        const { data } = await userService.updateUserPassword(props.user.id, form);

        ElMessage.success(data.message || t('users.messages.passwordUpdated'));
        emit('update:modelValue', false);
        emit('saved');
    } catch (error) {
        serverErrors.value = error.response?.data?.errors || {};
        ElMessage.error(error.response?.data?.message || t('common.error'));
    } finally {
        loading.value = false;
    }
}
</script>
