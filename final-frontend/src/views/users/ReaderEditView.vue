<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import ReaderFields from '@/components/ReaderFields.vue';
import { avatarError, readerAdminErrors } from '@/services/readerValidation';
import api from '@/services/api';

const route = useRoute();
const router = useRouter();

const step = ref(1); // 1: Nhập thông tin, 2: Xác nhận thông tin, 3: Hoàn tất
const loading = ref(true);
const busy = ref(false);
const generalError = ref('');
const errors = ref({});
const formElement = ref(null);

const existingAvatar = ref('');
const missingUserCodeInitially = ref(false);
const avatarFile = ref(null);
const previewUrl = ref('');
const updatedReader = ref(null);

const form = reactive({
  name: '',
  type: '',
  user_code: '',
  email: '',
  password: '',
  description: '',
});

const steps = [
  { id: 1, label: 'Nhập thông tin' },
  { id: 2, label: 'Xác nhận thông tin' },
  { id: 3, label: 'Hoàn tất' },
];

const displayAvatarUrl = computed(() => {
  if (previewUrl.value) return previewUrl.value;
  if (existingAvatar.value) return `/web/avatar/${encodeURIComponent(existingAvatar.value)}`;
  return '';
});

function revokePreview() {
  if (previewUrl.value) {
    URL.revokeObjectURL(previewUrl.value);
    previewUrl.value = '';
  }
}

function chooseAvatar(file) {
  revokePreview();
  avatarFile.value = file || null;
  if (file) {
    previewUrl.value = URL.createObjectURL(file);
  }
}

function fillFromReader(user) {
  form.name = String(user.name ?? '');
  form.type = user.type != null ? String(user.type) : '';
  form.user_code = String(user.user_code ?? '');
  form.email = String(user.email ?? '');
  form.password = '';
  form.description = String(user.description ?? '');
  existingAvatar.value = String(user.avatar ?? '');
  missingUserCodeInitially.value = !user.user_code;
}

async function loadReader() {
  const rawId = String(route.params.id ?? '').trim();
  if (!/^[1-9]\d*$/.test(rawId)) {
    await router.replace('/admin/users');
    return;
  }

  loading.value = true;
  step.value = 1;
  errors.value = {};
  generalError.value = '';
  updatedReader.value = null;
  avatarFile.value = null;
  revokePreview();

  try {
    const response = await api.get('/app/controller/readers.php', { id: rawId });
    const user = response?.data;
    if (!user) {
      await router.replace('/admin/users');
      return;
    }
    fillFromReader(user);
  } catch (err) {
    // Theo đặc tả No10: ID không tồn tại -> quay về màn hình tìm kiếm.
    if (err?.status === 404 || err?.status === 422) {
      await router.replace('/admin/users');
      return;
    }
    generalError.value = err?.message || 'Không thể tải thông tin bạn đọc.';
  } finally {
    loading.value = false;
  }
}

function buildFormData() {
  const data = new FormData();
  data.append('name', form.name);
  data.append('type', String(form.type));
  data.append('user_code', form.user_code);
  data.append('email', form.email);
  data.append('password', form.password);
  data.append('description', form.description);
  if (avatarFile.value) {
    data.append('avatar', avatarFile.value);
  }
  return data;
}

async function submitStep() {
  if (busy.value) return;

  if (step.value === 1) {
    const localErrors = readerAdminErrors(form, { edit: true });
    if (avatarFile.value) {
      const avatarIssue = avatarError(avatarFile.value);
      if (avatarIssue) localErrors.avatar = avatarIssue;
    }
    if (Object.keys(localErrors).length > 0) {
      errors.value = localErrors;
      await nextTick();
      formElement.value?.querySelector('[aria-invalid=true]')?.focus();
      return;
    }
  }

  busy.value = true;
  errors.value = {};
  generalError.value = '';

  const action = step.value === 1 ? 'validate' : 'update';
  const id = encodeURIComponent(route.params.id);

  try {
    const response = await api.post(
      `/app/controller/readers.php?action=${action}&id=${id}`,
      buildFormData()
    );

    if (step.value === 1) {
      const normalized = response?.data;
      if (normalized) {
        form.name = normalized.name ?? form.name;
        form.email = normalized.email ?? form.email;
        form.type = normalized.type != null ? String(normalized.type) : form.type;
        form.user_code = normalized.user_code ?? form.user_code;
        form.description = normalized.description ?? form.description;
      }
      step.value = 2;
    } else {
      updatedReader.value = response?.data || null;
      if (updatedReader.value) {
        existingAvatar.value = String(updatedReader.value.avatar ?? existingAvatar.value);
      }
      form.password = '';
      avatarFile.value = null;
      revokePreview();
      step.value = 3;
    }
  } catch (err) {
    if (err?.status === 404) {
      await router.replace('/admin/users');
      return;
    }
    errors.value = err?.errors || {};
    const hasFieldErr = Object.keys(errors.value).length > 0;
    generalError.value = hasFieldErr ? '' : err?.message || 'Không thể cập nhật thông tin bạn đọc.';

    if (err?.status === 422 || err?.status === 409) {
      step.value = 1;
      await nextTick();
      formElement.value?.querySelector('[aria-invalid=true]')?.focus();
    }
  } finally {
    busy.value = false;
  }
}

function handleBackToInput() {
  errors.value = {};
  generalError.value = '';
  step.value = 1;
}

function handleContinueEditing() {
  errors.value = {};
  generalError.value = '';
  if (updatedReader.value) {
    fillFromReader(updatedReader.value);
  }
  avatarFile.value = null;
  revokePreview();
  step.value = 1;
}

onMounted(loadReader);

watch(
  () => route.params.id,
  (newId, oldId) => {
    if (newId !== oldId) {
      loadReader();
    }
  }
);

onBeforeUnmount(() => {
  revokePreview();
  form.password = '';
});
</script>

<template>
  <div class="reader-edit-wrap">
    <div class="page-head">
      <div>
        <div class="breadcrumb">
          <RouterLink to="/admin">Trang chủ</RouterLink>
          <span>/</span>
          <RouterLink to="/admin/users">Bạn đọc</RouterLink>
          <span>/</span>
          <span>Sửa</span>
        </div>
        <h1 class="page-title">Sửa thông tin bạn đọc</h1>
        <p class="page-subtitle">
          Cập nhật hồ sơ, bổ sung mã sinh viên / giáo viên và phân loại bạn đọc.
        </p>
      </div>

      <RouterLink class="btn" to="/admin/users">← Danh sách bạn đọc</RouterLink>
    </div>

    <ol class="stepper" aria-label="Tiến trình sửa thông tin bạn đọc">
      <li
        v-for="s in steps"
        :key="s.id"
        class="stepper-item"
        :class="{ active: step === s.id, done: step > s.id }"
      >
        <span class="step-dot">
          <svg v-if="step > s.id" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path
              fill-rule="evenodd"
              d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z"
              clip-rule="evenodd"
            />
          </svg>
          <span v-else>{{ s.id }}</span>
        </span>
        <span class="step-label">{{ s.label }}</span>
      </li>
    </ol>

    <div v-if="generalError" class="alert alert-error" role="alert">{{ generalError }}</div>

    <section v-if="loading" class="card">
      <p class="alert alert-info" style="margin: 0">Đang tải thông tin bạn đọc...</p>
    </section>

    <!-- Bước 1: NHẬP THÔNG TIN -->
    <section v-else-if="step === 1" class="card">
      <h2 class="card-title">1. Nhập thông tin bạn đọc</h2>

      <div v-if="missingUserCodeInitially" class="alert alert-info">
        Bạn đọc này tự đăng ký và chưa có mã sinh viên / giáo viên. Hãy bổ sung
        <strong>Mã SV / GV</strong> và kiểm tra lại <strong>Phân loại</strong>.
      </div>

      <form ref="formElement" novalidate @submit.prevent="submitStep">
        <fieldset :disabled="busy" style="border: 0; padding: 0; margin: 0">
          <ReaderFields
            :form="form"
            :errors="errors"
            :is-edit="true"
            :existing-avatar="existingAvatar"
            @avatar="chooseAvatar"
          />

          <div v-if="previewUrl" class="new-avatar-preview">
            <img :src="previewUrl" alt="Ảnh đại diện mới đã chọn" class="avatar-preview-img" />
            <div>
              <strong>Ảnh mới: {{ avatarFile?.name }}</strong>
              <div class="field-hint">Ảnh cũ sẽ được thay thế sau khi bạn bấm Cập nhật.</div>
            </div>
          </div>

          <div class="form-actions">
            <RouterLink class="btn" to="/admin/users">Hủy</RouterLink>
            <button type="submit" class="btn btn-primary" :disabled="busy">
              {{ busy ? 'Đang kiểm tra...' : 'Xác nhận' }}
            </button>
          </div>
        </fieldset>
      </form>
    </section>

    <!-- Bước 2: XÁC NHẬN THÔNG TIN -->
    <section v-else-if="step === 2" class="card">
      <h2 class="card-title">2. Xác nhận thông tin</h2>

      <div class="alert alert-info">
        Vui lòng kiểm tra kỹ thông tin bạn đọc trước khi bấm <strong>Cập nhật</strong>.
      </div>

      <dl class="review-list">
        <div class="review-row">
          <dt>Họ và tên</dt>
          <dd class="review-strong">{{ form.name }}</dd>
        </div>
        <div class="review-row">
          <dt>Phân loại</dt>
          <dd>{{ Number(form.type) === 1 ? 'Giáo viên' : 'Sinh viên' }}</dd>
        </div>
        <div class="review-row">
          <dt>Mã người dùng</dt>
          <dd><span class="code-pill">{{ form.user_code }}</span></dd>
        </div>
        <div class="review-row">
          <dt>Email</dt>
          <dd>{{ form.email }}</dd>
        </div>
        <div class="review-row">
          <dt>Mật khẩu mới</dt>
          <dd>
            <span v-if="form.password">•••••••• (sẽ cập nhật mật khẩu mới)</span>
            <span v-else class="muted">Không thay đổi (giữ mật khẩu cũ)</span>
          </dd>
        </div>
        <div class="review-row">
          <dt>Mô tả chi tiết</dt>
          <dd class="review-desc">{{ form.description }}</dd>
        </div>
        <div class="review-row">
          <dt>Avatar</dt>
          <dd>
            <div v-if="displayAvatarUrl" class="review-avatar">
              <img :src="displayAvatarUrl" alt="Ảnh đại diện xác nhận" class="avatar-preview-img" />
              <span v-if="avatarFile">Ảnh mới: {{ avatarFile.name }}</span>
              <span v-else class="muted">Giữ ảnh hiện tại ({{ existingAvatar }})</span>
            </div>
            <span v-else class="muted">Chưa có ảnh đại diện</span>
          </dd>
        </div>
      </dl>

      <div class="form-actions">
        <button type="button" class="btn" :disabled="busy" @click="handleBackToInput">
          Sửa lại
        </button>
        <button type="button" class="btn btn-primary" :disabled="busy" @click="submitStep">
          {{ busy ? 'Đang cập nhật...' : 'Cập nhật' }}
        </button>
      </div>
    </section>

    <!-- Bước 3: HOÀN TẤT -->
    <section v-else class="card done-card">
      <div class="done-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
        </svg>
      </div>

      <h2 class="done-title">Bạn đã cập nhật thành công người dùng.</h2>

      <div v-if="updatedReader" class="done-summary">
        <span class="code-pill">{{ updatedReader.user_code }}</span>
        <strong>{{ updatedReader.name }}</strong>
        <span class="badge badge-primary">
          {{ Number(updatedReader.type) === 1 ? 'Giáo viên' : 'Sinh viên' }}
        </span>
        <span class="muted">{{ updatedReader.email }}</span>
      </div>

      <div class="done-actions">
        <RouterLink class="btn btn-primary" to="/admin/users">Xem danh sách bạn đọc</RouterLink>
        <button type="button" class="btn" @click="handleContinueEditing">Tiếp tục sửa</button>
        <RouterLink class="btn" to="/admin">Trở về trang chủ admin</RouterLink>
      </div>
    </section>
  </div>
</template>

<style scoped>
.reader-edit-wrap {
  max-width: 760px;
  margin: 0 auto;
}

.stepper {
  list-style: none;
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 10px;
  padding: 0;
  margin: 0 0 20px;
}

.stepper-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 14px;
  border-radius: var(--radius-md);
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text-muted);
  font-size: 13px;
  font-weight: 500;
}

.step-dot {
  width: 24px;
  height: 24px;
  border-radius: 50%;
  flex: none;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 12px;
  font-weight: 700;
  background: var(--surface-muted);
  border: 1px solid var(--border-strong);
  color: var(--text-muted);
}

.step-dot svg {
  width: 14px;
  height: 14px;
}

.stepper-item.active {
  border-color: var(--primary-border);
  background: var(--primary-soft);
  color: var(--primary-hover);
  font-weight: 600;
}

.stepper-item.active .step-dot {
  background: var(--primary);
  border-color: var(--primary);
  color: #fff;
}

.stepper-item.done {
  border-color: var(--success-border);
  background: var(--success-bg);
  color: var(--success-text);
}

.stepper-item.done .step-dot {
  background: #16a34a;
  border-color: #16a34a;
  color: #fff;
}

.new-avatar-preview,
.review-avatar {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 12px;
}

.review-avatar {
  margin-bottom: 0;
}

.avatar-preview-img {
  width: 56px;
  height: 56px;
  border-radius: 50%;
  object-fit: cover;
  border: 1px solid var(--border);
  flex: none;
}

.form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 20px;
  padding-top: 16px;
  border-top: 1px solid var(--border);
}

.review-list {
  margin: 0;
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  overflow: hidden;
}

.review-row {
  display: grid;
  grid-template-columns: 180px minmax(0, 1fr);
  gap: 12px;
  padding: 12px 16px;
  border-bottom: 1px solid var(--border);
  align-items: center;
}

.review-row:last-child {
  border-bottom: 0;
}

.review-row dt {
  font-size: 13px;
  font-weight: 600;
  color: var(--text-muted);
}

.review-row dd {
  margin: 0;
  font-size: 14px;
  color: var(--text);
}

.review-strong {
  font-weight: 600;
}

.review-desc {
  white-space: pre-wrap;
  word-break: break-word;
}

.muted {
  color: var(--text-muted);
}

.done-card {
  text-align: center;
  padding: 36px 24px;
}

.done-icon {
  width: 56px;
  height: 56px;
  margin: 0 auto 16px;
  border-radius: 50%;
  background: var(--success-bg);
  border: 1px solid var(--success-border);
  color: #16a34a;
  display: flex;
  align-items: center;
  justify-content: center;
}

.done-icon svg {
  width: 28px;
  height: 28px;
}

.done-title {
  margin: 0 0 16px;
  font-size: 19px;
  font-weight: 700;
  color: var(--text);
}

.done-summary {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
  justify-content: center;
  padding: 10px 16px;
  margin-bottom: 24px;
  border-radius: var(--radius-md);
  background: var(--surface-muted);
  border: 1px solid var(--border);
}

.done-actions {
  display: flex;
  justify-content: center;
  gap: 10px;
  flex-wrap: wrap;
}

@media (max-width: 640px) {
  .stepper {
    grid-template-columns: 1fr;
  }

  .review-row {
    grid-template-columns: 1fr;
    gap: 4px;
  }
}
</style>
