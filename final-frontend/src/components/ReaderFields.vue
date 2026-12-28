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
  ['name', 'Họ và tên', 'text', true, 100],
  ['user_code', 'Mã SV / GV', 'text', true, 10],
  ['email', 'Email', 'email', true, 100],
  ['password', props.isEdit ? 'Mật khẩu mới' : 'Mật khẩu ban đầu', 'password', !props.isEdit, 32],
]);

const existingAvatarUrl = computed(() => {
  if (!props.existingAvatar) return '';
  return `/web/avatar/${encodeURIComponent(props.existingAvatar)}`;
});
</script>

<template>
  <template v-for="[key, label, type, required, max] in fields" :key="key">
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
        :maxlength="max"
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

    <div v-if="key === 'name'" class="field-group">
      <label for="reader-form-type" class="field-label">Phân loại <span class="req">*</span></label>
      <select
        id="reader-form-type"
        v-model="form.type"
        class="select"
        :class="{ 'has-error': Boolean(errors.type) }"
        :aria-invalid="!!errors.type"
      >
        <option value="">Chọn phân loại</option>
        <option value="1">Giáo viên</option>
        <option value="2">Sinh viên</option>
      </select>
      <span class="field-error">{{ errors.type }}</span>
    </div>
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
      maxlength="1000"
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
