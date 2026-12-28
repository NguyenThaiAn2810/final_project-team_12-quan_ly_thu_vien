<script setup>
import { computed } from 'vue';

// Form dùng chung cho No9 (A) và No10 (B): name, type, user_code, email, password, description, avatar.
const props = defineProps({
  form: { type: Object, required: true },
  errors: { type: Object, default: () => ({}) },
  isEdit: { type: Boolean, default: false },
  existingAvatar: { type: String, default: '' },
});

defineEmits(['avatar']);

const fields = computed(() => [
  ['name', 'Họ và tên', 'text', true],
  ['user_code', 'Mã SV / GV', 'text', true],
  ['email', 'Email', 'email', true],
  ['password', props.isEdit ? 'Mật khẩu mới' : 'Mật khẩu ban đầu', 'password', !props.isEdit],
]);

const existingAvatarUrl = computed(() => {
  if (!props.existingAvatar) return '';
  return `/web/avatar/${encodeURIComponent(props.existingAvatar)}`;
});
</script>

<template>
  <template v-for="[key, label, type, required] in fields" :key="key">
    <div class="field-group">
      <label class="field-label" :for="'reader-' + key">
        {{ label }} <span v-if="required" class="req">*</span>
      </label>
      <input
        :id="'reader-' + key"
        v-model="form[key]"
        class="input"
        :class="{ 'has-error': Boolean(errors[key]) }"
        :type="type"
        :autocomplete="key === 'password' ? 'new-password' : 'off'"
        :aria-invalid="!!errors[key]"
        :aria-describedby="'reader-error-' + key"
      />
      <span :id="'reader-error-' + key" class="field-error">{{ errors[key] }}</span>
      <span v-if="key === 'user_code'" class="field-hint">
        Chữ cái / chữ số tiếng Anh (ASCII), tối đa 10 ký tự.
      </span>
      <span v-if="key === 'password'" class="field-hint">
        <template v-if="isEdit">Bỏ trống nếu giữ nguyên mật khẩu cũ. </template>
        Từ 8 đến 32 ký tự, có cả chữ và số.
      </span>
    </div>

    <fieldset v-if="key === 'name'" id="reader-form-type" class="field-group reader-type">
      <legend class="field-label">Phân loại <span class="req">*</span></legend>
      <label v-for="(option, i) in ['Giáo viên', 'Sinh viên']" :key="option">
        <input v-model="form.type" type="radio" name="reader-type" :value="String(i + 1)"
          :aria-invalid="!!errors.type" aria-describedby="reader-error-type" />
        {{ option }}
      </label>
      <span id="reader-error-type" class="field-error">{{ errors.type }}</span>
    </fieldset>
  </template>

  <div class="field-group">
    <label for="reader-description" class="field-label">
      Mô tả chi tiết <span class="req">*</span>
    </label>
    <textarea
      id="reader-description"
      v-model="form.description"
      class="input"
      :class="{ 'has-error': Boolean(errors.description) }"
      style="height: 100px; padding: 10px"
      :aria-invalid="!!errors.description"
    ></textarea>
    <span class="field-hint">Tối đa 1000 ký tự.</span>
    <span class="field-error">{{ errors.description }}</span>
  </div>

  <div class="field-group">
    <label for="reader-avatar" class="field-label">
      Ảnh đại diện <span v-if="!isEdit" class="req">*</span>
    </label>
    <div v-if="isEdit && existingAvatarUrl" style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px">
      <img
        :src="existingAvatarUrl"
        alt="Ảnh đại diện hiện tại"
        style="width: 48px; height: 48px; border-radius: 50%; object-fit: cover; border: 1px solid var(--border)"
      />
      <span class="field-hint">Ảnh hiện tại: {{ existingAvatar }}</span>
    </div>
    <input
      id="reader-avatar"
      type="file"
      style="max-width:100%"
      accept=".jpg,.jpeg,.png,.gif"
      :aria-invalid="!!errors.avatar"
      @change="$emit('avatar', $event.target.files?.[0] || null)"
    />
    <span class="field-hint">
      JPG, PNG hoặc GIF, tối đa 2MB.
      <template v-if="isEdit">Bỏ trống để giữ ảnh đại diện hiện tại.</template>
    </span>
    <span class="field-error">{{ errors.avatar }}</span>
  </div>
</template>

<style scoped>
.reader-type { border: 0; padding: 0; min-width: 0; }
.reader-type label { display: inline-flex; align-items: center; gap: 6px; margin-right: 20px; }
.reader-type input { accent-color: var(--primary); }
</style>
