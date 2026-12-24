<script setup>
import { onMounted, reactive, ref, watch } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import api from '@/services/api';

const route = useRoute();
const router = useRouter();

const step = ref(1); // 1: Nhập thông tin, 2: Xác nhận thông tin, 3: Hoàn tất
const loading = ref(true);
const submitting = ref(false);
const generalError = ref('');
const updatedCategory = ref(null);

const form = reactive({
  code: '',
  name: '',
  sort_order: '',
});

const fieldErrors = reactive({
  code: '',
  name: '',
  sort_order: '',
});

const steps = [
  { id: 1, label: 'Nhập thông tin' },
  { id: 2, label: 'Xác nhận thông tin' },
  { id: 3, label: 'Hoàn tất' },
];

function clearErrors() {
  generalError.value = '';
  fieldErrors.code = '';
  fieldErrors.name = '';
  fieldErrors.sort_order = '';
}

function applyApiError(err) {
  const errors = err?.errors || {};
  fieldErrors.code = errors.code || '';
  fieldErrors.name = errors.name || '';
  fieldErrors.sort_order = errors.sort_order || '';

  const hasFieldError = Boolean(fieldErrors.code || fieldErrors.name || fieldErrors.sort_order);
  generalError.value = hasFieldError ? '' : err?.message || 'Có lỗi xảy ra, vui lòng thử lại.';
}

async function loadCategory() {
  const id = String(route.params.id ?? '').trim();
  if (!/^[1-9]\d*$/.test(id)) {
    await router.replace('/admin/categories');
    return;
  }

  loading.value = true;
  step.value = 1;
  updatedCategory.value = null;
  clearErrors();

  try {
    const response = await api.get('/app/controller/categories.php', { id });
    const item = response?.data;
    if (!item) {
      await router.replace('/admin/categories');
      return;
    }
    form.code = String(item.code ?? '');
    form.name = String(item.name ?? '');
    form.sort_order = String(item.sort_order ?? '');
  } catch (err) {
    // Theo đặc tả No4: ID không tồn tại hoặc không hợp lệ -> quay về màn hình tìm kiếm.
    if (err?.status === 404 || err?.status === 422) {
      await router.replace('/admin/categories');
      return;
    }
    generalError.value = err?.message || 'Không thể tải thông tin thể loại.';
  } finally {
    loading.value = false;
  }
}

async function handleValidateStep() {
  clearErrors();
  submitting.value = true;
  try {
    const response = await api.post(
      `/app/controller/categories.php?action=validate&id=${encodeURIComponent(route.params.id)}`,
      {
        code: form.code,
        name: form.name,
        sort_order: form.sort_order,
      }
    );
    const validated = response?.data;
    if (validated) {
      form.code = validated.code;
      form.name = validated.name;
      form.sort_order = String(validated.sort_order);
    }
    step.value = 2;
  } catch (err) {
    if (err?.status === 404) {
      await router.replace('/admin/categories');
      return;
    }
    applyApiError(err);
  } finally {
    submitting.value = false;
  }
}

function handleBackToInput() {
  clearErrors();
  step.value = 1;
}

async function handleUpdate() {
  clearErrors();
  submitting.value = true;
  try {
    const response = await api.put(
      `/app/controller/categories.php?id=${encodeURIComponent(route.params.id)}`,
      {
        code: form.code,
        name: form.name,
        sort_order: form.sort_order,
      }
    );
    updatedCategory.value = response?.data || {
      code: form.code,
      name: form.name,
      sort_order: Number(form.sort_order),
    };
    step.value = 3;
  } catch (err) {
    if (err?.status === 404) {
      await router.replace('/admin/categories');
      return;
    }
    applyApiError(err);
    if (err?.status === 422 || err?.status === 409) {
      step.value = 1;
    }
  } finally {
    submitting.value = false;
  }
}

function handleContinueEditing() {
  clearErrors();
  if (updatedCategory.value) {
    form.code = String(updatedCategory.value.code ?? form.code);
    form.name = String(updatedCategory.value.name ?? form.name);
    form.sort_order = String(updatedCategory.value.sort_order ?? form.sort_order);
  }
  step.value = 1;
}

onMounted(loadCategory);

watch(
  () => route.params.id,
  (newId, oldId) => {
    if (newId !== oldId) {
      loadCategory();
    }
  }
);
</script>

<template>
  <div class="edit-wrap">
    <div class="page-head">
      <div>
        <div class="breadcrumb">
          <RouterLink to="/admin">Trang chủ</RouterLink>
          <span>/</span>
          <RouterLink to="/admin/categories">Thể loại</RouterLink>
          <span>/</span>
          <span>Sửa</span>
        </div>
        <h1 class="page-title">Sửa thể loại</h1>
        <p class="page-subtitle">Cập nhật thông tin thể loại, kiểm tra dữ liệu và xác nhận trước khi lưu.</p>
      </div>

      <RouterLink class="btn" to="/admin/categories">← Danh sách thể loại</RouterLink>
    </div>

    <!-- Thanh tiến trình 3 bước -->
    <ol class="stepper" aria-label="Tiến trình cập nhật thể loại">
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

    <div v-if="generalError" class="alert alert-error">{{ generalError }}</div>

    <section v-if="loading" class="card">
      <p class="alert alert-info" style="margin: 0">Đang tải thông tin thể loại...</p>
    </section>

    <!-- Bước 1: NHẬP THÔNG TIN -->
    <section v-else-if="step === 1" class="card form-card">
      <h2 class="card-title">1. Nhập thông tin thể loại</h2>

      <form novalidate @submit.prevent="handleValidateStep">
        <div class="field-group">
          <label class="field-label" for="edit-cat-code">
            Mã thể loại <span class="req">*</span>
          </label>
          <input
            id="edit-cat-code"
            v-model="form.code"
            type="text"
            class="input"
            :class="{ 'has-error': Boolean(fieldErrors.code) }"
            autocomplete="off"
            placeholder="Ví dụ: CNTT"
          />
          <div v-if="fieldErrors.code" class="field-error">{{ fieldErrors.code }}</div>
          <span class="field-hint">Tối đa 10 ký tự, chỉ gồm chữ cái in hoa (A–Z) và chữ số (0–9).</span>
        </div>

        <div class="field-group">
          <label class="field-label" for="edit-cat-name">
            Tên thể loại <span class="req">*</span>
          </label>
          <input
            id="edit-cat-name"
            v-model="form.name"
            type="text"
            class="input"
            :class="{ 'has-error': Boolean(fieldErrors.name) }"
            autocomplete="off"
            placeholder="Ví dụ: Công nghệ thông tin"
          />
          <div v-if="fieldErrors.name" class="field-error">{{ fieldErrors.name }}</div>
          <span class="field-hint">Tối đa 50 ký tự, không trùng với thể loại khác.</span>
        </div>

        <div class="field-group">
          <label class="field-label" for="edit-cat-sort-order">
            Thứ tự hiển thị <span class="req">*</span>
          </label>
          <input
            id="edit-cat-sort-order"
            v-model="form.sort_order"
            type="text"
            inputmode="numeric"
            class="input"
            :class="{ 'has-error': Boolean(fieldErrors.sort_order) }"
            autocomplete="off"
            placeholder="Nhập số từ 0 đến 999 (vd: 10)"
          />
          <div v-if="fieldErrors.sort_order" class="field-error">{{ fieldErrors.sort_order }}</div>
          <span class="field-hint">Số nguyên từ 0 đến 999; số nhỏ hơn hiển thị trước trong danh sách chọn.</span>
        </div>

        <div class="form-actions">
          <RouterLink class="btn" to="/admin/categories">Hủy</RouterLink>
          <button type="submit" class="btn btn-primary" :disabled="submitting">
            {{ submitting ? 'Đang kiểm tra...' : 'Xác nhận' }}
          </button>
        </div>
      </form>
    </section>

    <!-- Bước 2: XÁC NHẬN THÔNG TIN -->
    <section v-else-if="step === 2" class="card form-card">
      <h2 class="card-title">2. Xác nhận thông tin</h2>

      <div class="alert alert-info">
        Vui lòng kiểm tra kỹ thông tin bên dưới trước khi bấm <strong>Cập nhật</strong>.
      </div>

      <dl class="review-list">
        <div class="review-row">
          <dt>Mã thể loại</dt>
          <dd><span class="code-pill">{{ form.code }}</span></dd>
        </div>
        <div class="review-row">
          <dt>Tên thể loại</dt>
          <dd class="review-strong">{{ form.name }}</dd>
        </div>
        <div class="review-row">
          <dt>Thứ tự hiển thị</dt>
          <dd>{{ form.sort_order }}</dd>
        </div>
      </dl>

      <div class="form-actions">
        <button type="button" class="btn" :disabled="submitting" @click="handleBackToInput">
          Sửa lại
        </button>
        <button type="button" class="btn btn-primary" :disabled="submitting" @click="handleUpdate">
          {{ submitting ? 'Đang cập nhật...' : 'Cập nhật' }}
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

      <h2 class="done-title">Bạn đã cập nhật thành công thể loại.</h2>

      <div v-if="updatedCategory" class="done-summary">
        <span class="code-pill">{{ updatedCategory.code }}</span>
        <strong>{{ updatedCategory.name }}</strong>
        <span class="badge">Thứ tự: {{ updatedCategory.sort_order }}</span>
      </div>

      <div class="done-actions">
        <RouterLink class="btn btn-primary" to="/admin/categories">Xem danh sách thể loại</RouterLink>
        <button type="button" class="btn" @click="handleContinueEditing">Tiếp tục sửa</button>
        <RouterLink class="btn" to="/admin">Trở về trang chủ admin</RouterLink>
      </div>
    </section>
  </div>
</template>

<style scoped>
.edit-wrap {
  max-width: 740px;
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

.form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 22px;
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
  padding: 13px 16px;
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
  margin: 0 0 14px;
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
