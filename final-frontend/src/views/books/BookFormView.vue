<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import api, { bookCoverUrl } from '@/services/api';

const route = useRoute();
const router = useRouter();

const isEdit = computed(() => Boolean(route.params.id));
const currentYear = new Date().getFullYear();

const step = ref(1); // 1: Nhập thông tin, 2: Xác nhận thông tin, 3: Hoàn tất
const loading = ref(true);
const submitting = ref(false);
const generalError = ref('');

const categories = ref([]);
const existingCover = ref('');
const borrowedCount = ref(0);
const coverFile = ref(null);
const coverPreviewUrl = ref('');
const fileInputRef = ref(null);
const savedBook = ref(null);

const form = reactive({
  category_id: '',
  isbn: '',
  name: '',
  author: '',
  publisher: '',
  publish_year: '',
  shelf: '',
  quantity: '1',
  description: '',
});

const fieldErrors = reactive({
  category_id: '',
  isbn: '',
  name: '',
  author: '',
  publisher: '',
  publish_year: '',
  shelf: '',
  quantity: '',
  cover: '',
  description: '',
});

const steps = [
  { id: 1, label: 'Nhập thông tin' },
  { id: 2, label: 'Xác nhận thông tin' },
  { id: 3, label: 'Hoàn tất' },
];

const selectedCategoryLabel = computed(() => {
  const found = categories.value.find((c) => String(c.id) === String(form.category_id));
  return found ? `${found.name} (${found.code})` : '—';
});

const activeCoverPreview = computed(() => {
  if (coverPreviewUrl.value) return coverPreviewUrl.value;
  if (existingCover.value) return bookCoverUrl(existingCover.value);
  return '';
});

function clearErrors() {
  generalError.value = '';
  Object.keys(fieldErrors).forEach((key) => {
    fieldErrors[key] = '';
  });
}

function applyApiError(err) {
  const errors = err?.errors || {};
  let hasField = false;
  Object.keys(fieldErrors).forEach((key) => {
    fieldErrors[key] = errors[key] || '';
    if (fieldErrors[key]) hasField = true;
  });
  generalError.value = hasField ? '' : err?.message || 'Có lỗi xảy ra, vui lòng thử lại.';
}

function revokePreview() {
  if (coverPreviewUrl.value) {
    URL.revokeObjectURL(coverPreviewUrl.value);
    coverPreviewUrl.value = '';
  }
}

function resetFormValues() {
  form.category_id = '';
  form.isbn = '';
  form.name = '';
  form.author = '';
  form.publisher = '';
  form.publish_year = '';
  form.shelf = '';
  form.quantity = '1';
  form.description = '';
  existingCover.value = '';
  borrowedCount.value = 0;
  coverFile.value = null;
  revokePreview();
  if (fileInputRef.value) {
    fileInputRef.value.value = '';
  }
}

function handleCoverChange(event) {
  fieldErrors.cover = '';
  const file = event.target.files?.[0] || null;
  revokePreview();
  coverFile.value = file;
  if (file) {
    coverPreviewUrl.value = URL.createObjectURL(file);
  }
}

function clearSelectedCover() {
  fieldErrors.cover = '';
  coverFile.value = null;
  revokePreview();
  if (fileInputRef.value) {
    fileInputRef.value.value = '';
  }
}

function formatFileSize(bytes) {
  if (!bytes || bytes <= 0) return '0 KB';
  if (bytes >= 1024 * 1024) {
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
  }
  return `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

function buildFormData() {
  const fd = new FormData();
  fd.append('category_id', String(form.category_id ?? ''));
  fd.append('isbn', String(form.isbn ?? ''));
  fd.append('name', String(form.name ?? ''));
  fd.append('author', String(form.author ?? ''));
  fd.append('publisher', String(form.publisher ?? ''));
  fd.append('publish_year', String(form.publish_year ?? ''));
  fd.append('shelf', String(form.shelf ?? ''));
  fd.append('quantity', String(form.quantity ?? ''));
  fd.append('description', String(form.description ?? ''));
  if (coverFile.value) {
    fd.append('cover', coverFile.value);
  }
  return fd;
}

function fillFromBook(item) {
  form.category_id = item.category_id != null ? String(item.category_id) : '';
  form.isbn = item.isbn ?? '';
  form.name = item.name ?? '';
  form.author = item.author ?? '';
  form.publisher = item.publisher ?? '';
  form.publish_year = item.publish_year != null ? String(item.publish_year) : '';
  form.shelf = item.shelf ?? '';
  form.quantity = item.quantity != null ? String(item.quantity) : '1';
  form.description = item.description ?? '';
  existingCover.value = item.cover ?? '';
  borrowedCount.value = Number(item.borrowed_count ?? 0);
}

async function loadInitialData() {
  loading.value = true;
  step.value = 1;
  savedBook.value = null;
  clearErrors();
  resetFormValues();

  const rawId = isEdit.value ? String(route.params.id ?? '').trim() : '';
  if (isEdit.value && !/^[1-9]\d*$/.test(rawId)) {
    await router.replace('/admin/books');
    return;
  }

  try {
    const [catRes, bookRes] = await Promise.all([
      api.get('/app/controller/categories.php', { action: 'options' }),
      isEdit.value ? api.get('/app/controller/books.php', { id: rawId }) : Promise.resolve(null),
    ]);

    categories.value = Array.isArray(catRes?.data?.items) ? catRes.data.items : [];

    if (isEdit.value) {
      const book = bookRes?.data;
      if (!book) {
        await router.replace('/admin/books');
        return;
      }
      fillFromBook(book);
    }
  } catch (err) {
    if (isEdit.value && (err?.status === 404 || err?.status === 422)) {
      await router.replace('/admin/books');
      return;
    }
    generalError.value = err?.message || 'Không thể tải dữ liệu biểu mẫu sách.';
  } finally {
    loading.value = false;
  }
}

async function handleValidateStep() {
  clearErrors();
  submitting.value = true;
  try {
    const url = isEdit.value
      ? `/app/controller/books.php?action=validate&id=${encodeURIComponent(route.params.id)}`
      : '/app/controller/books.php?action=validate';
    const response = await api.post(url, buildFormData());
    const validated = response?.data;
    if (validated) {
      form.category_id = String(validated.category_id);
      form.isbn = validated.isbn ?? '';
      form.name = validated.name ?? '';
      form.author = validated.author ?? '';
      form.publisher = validated.publisher ?? '';
      form.publish_year = validated.publish_year != null ? String(validated.publish_year) : '';
      form.shelf = validated.shelf ?? '';
      form.quantity = String(validated.quantity);
      form.description = validated.description ?? '';
    }
    step.value = 2;
  } catch (err) {
    if (isEdit.value && err?.status === 404) {
      await router.replace('/admin/books');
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

async function handleSubmitSave() {
  clearErrors();
  submitting.value = true;
  try {
    // Dùng POST + multipart/form-data cho cả tạo mới và cập nhật vì PHP chỉ nạp $_POST/$_FILES với POST.
    const url = isEdit.value
      ? `/app/controller/books.php?action=update&id=${encodeURIComponent(route.params.id)}`
      : '/app/controller/books.php';
    const response = await api.post(url, buildFormData());
    savedBook.value = response?.data || null;
    if (savedBook.value) {
      existingCover.value = savedBook.value.cover ?? existingCover.value;
      borrowedCount.value = Number(savedBook.value.borrowed_count ?? borrowedCount.value);
    }
    coverFile.value = null;
    revokePreview();
    step.value = 3;
  } catch (err) {
    if (isEdit.value && err?.status === 404) {
      await router.replace('/admin/books');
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

function handleCreateAnother() {
  clearErrors();
  savedBook.value = null;
  resetFormValues();
  step.value = 1;
}

function handleContinueEditing() {
  clearErrors();
  if (savedBook.value) {
    fillFromBook(savedBook.value);
  }
  coverFile.value = null;
  revokePreview();
  step.value = 1;
}

onMounted(loadInitialData);

watch(
  () => route.params.id,
  (newId, oldId) => {
    if (newId !== oldId) {
      loadInitialData();
    }
  }
);

onBeforeUnmount(revokePreview);
</script>

<template>
  <div class="book-form-wrap">
    <div class="page-head">
      <div>
        <div class="breadcrumb">
          <RouterLink to="/admin">Trang chủ</RouterLink>
          <span>/</span>
          <RouterLink to="/admin/books">Sách</RouterLink>
          <span>/</span>
          <span>{{ isEdit ? 'Sửa' : 'Đăng ký' }}</span>
        </div>
        <h1 class="page-title">{{ isEdit ? 'Sửa thông tin sách' : 'Thêm sách mới' }}</h1>
        <p class="page-subtitle">
          {{
            isEdit
              ? 'Cập nhật thông tin đầu sách, kiểm tra số lượng hợp lệ và xác nhận trước khi lưu.'
              : 'Nhập thông tin đầu sách và ảnh bìa, kiểm tra dữ liệu và xác nhận trước khi lưu vào kho.'
          }}
        </p>
      </div>

      <RouterLink class="btn" to="/admin/books">← Danh sách sách</RouterLink>
    </div>

    <!-- Thanh tiến trình 3 bước -->
    <ol class="stepper" :aria-label="isEdit ? 'Tiến trình sửa sách' : 'Tiến trình đăng ký sách'">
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
      <p class="alert alert-info" style="margin: 0">Đang tải dữ liệu...</p>
    </section>

    <!-- Bước 1: NHẬP THÔNG TIN -->
    <section v-else-if="step === 1" class="card">
      <h2 class="card-title">1. Nhập thông tin sách</h2>

      <form novalidate @submit.prevent="handleValidateStep">
        <div class="form-grid">
          <!-- 1. Thể loại -->
          <div class="field-group">
            <label class="field-label" for="book-category">
              Thể loại <span class="req">*</span>
            </label>
            <select
              id="book-category"
              v-model="form.category_id"
              class="select"
              :class="{ 'has-error': Boolean(fieldErrors.category_id) }"
            >
              <option value="">-- Chọn thể loại --</option>
              <option v-for="cat in categories" :key="cat.id" :value="String(cat.id)">
                {{ cat.name }} ({{ cat.code }})
              </option>
            </select>
            <div v-if="fieldErrors.category_id" class="field-error">{{ fieldErrors.category_id }}</div>
          </div>

          <!-- 2. ISBN -->
          <div class="field-group">
            <label class="field-label" for="book-isbn">ISBN</label>
            <input
              id="book-isbn"
              v-model="form.isbn"
              type="text"
              class="input"
              :class="{ 'has-error': Boolean(fieldErrors.isbn) }"
              autocomplete="off"
              placeholder="Ví dụ: 978-604-300-101-1"
            />
            <div v-if="fieldErrors.isbn" class="field-error">{{ fieldErrors.isbn }}</div>
            <span class="field-hint">10 hoặc 13 chữ số (cho phép nhập dấu gạch ngang).</span>
          </div>

          <!-- 3. Tên sách -->
          <div class="field-group span-2">
            <label class="field-label" for="book-name">
              Tên sách <span class="req">*</span>
            </label>
            <input
              id="book-name"
              v-model="form.name"
              type="text"
              class="input"
              :class="{ 'has-error': Boolean(fieldErrors.name) }"
              autocomplete="off"
              placeholder="Nhập tên đầu sách..."
            />
            <div v-if="fieldErrors.name" class="field-error">{{ fieldErrors.name }}</div>
            <span class="field-hint">Tối đa 250 ký tự.</span>
          </div>

          <!-- 4. Tác giả -->
          <div class="field-group">
            <label class="field-label" for="book-author">
              Tác giả <span class="req">*</span>
            </label>
            <input
              id="book-author"
              v-model="form.author"
              type="text"
              class="input"
              :class="{ 'has-error': Boolean(fieldErrors.author) }"
              autocomplete="off"
              placeholder="Ví dụ: Nguyễn Văn An"
            />
            <div v-if="fieldErrors.author" class="field-error">{{ fieldErrors.author }}</div>
            <span class="field-hint">Tối đa 250 ký tự; nhiều tác giả ngăn cách bằng dấu phẩy.</span>
          </div>

          <!-- 5. Nhà xuất bản -->
          <div class="field-group">
            <label class="field-label" for="book-publisher">Nhà xuất bản</label>
            <input
              id="book-publisher"
              v-model="form.publisher"
              type="text"
              class="input"
              :class="{ 'has-error': Boolean(fieldErrors.publisher) }"
              autocomplete="off"
              placeholder="Ví dụ: NXB Khoa học và Kỹ thuật"
            />
            <div v-if="fieldErrors.publisher" class="field-error">{{ fieldErrors.publisher }}</div>
            <span class="field-hint">Tối đa 100 ký tự.</span>
          </div>

          <!-- 6. Năm xuất bản -->
          <div class="field-group">
            <label class="field-label" for="book-publish-year">Năm xuất bản</label>
            <input
              id="book-publish-year"
              v-model="form.publish_year"
              type="text"
              inputmode="numeric"
              class="input"
              :class="{ 'has-error': Boolean(fieldErrors.publish_year) }"
              autocomplete="off"
              :placeholder="`1900 – ${currentYear}`"
            />
            <div v-if="fieldErrors.publish_year" class="field-error">{{ fieldErrors.publish_year }}</div>
            <span class="field-hint">Số nguyên từ 1900 đến {{ currentYear }}.</span>
          </div>

          <!-- 7. Vị trí kệ -->
          <div class="field-group">
            <label class="field-label" for="book-shelf">Vị trí kệ</label>
            <input
              id="book-shelf"
              v-model="form.shelf"
              type="text"
              class="input"
              :class="{ 'has-error': Boolean(fieldErrors.shelf) }"
              autocomplete="off"
              placeholder="Ví dụ: A2-05"
            />
            <div v-if="fieldErrors.shelf" class="field-error">{{ fieldErrors.shelf }}</div>
            <span class="field-hint">Dãy – kệ – tầng, tối đa 20 ký tự.</span>
          </div>

          <!-- 8. Số lượng -->
          <div class="field-group">
            <label class="field-label" for="book-quantity">
              Số lượng <span class="req">*</span>
            </label>
            <input
              id="book-quantity"
              v-model="form.quantity"
              type="text"
              inputmode="numeric"
              class="input"
              :class="{ 'has-error': Boolean(fieldErrors.quantity) }"
              autocomplete="off"
              placeholder="1 – 999"
            />
            <div v-if="fieldErrors.quantity" class="field-error">{{ fieldErrors.quantity }}</div>
            <span class="field-hint">
              Số nguyên từ 1 đến 999.
              <template v-if="isEdit && borrowedCount > 0">
                Hiện đang có <strong>{{ borrowedCount }}</strong> cuốn được mượn (không được nhỏ hơn {{ borrowedCount }}).
              </template>
            </span>
          </div>

          <!-- 9. Ảnh bìa -->
          <div class="field-group">
            <label class="field-label" for="book-cover">Ảnh bìa</label>
            <input
              id="book-cover"
              ref="fileInputRef"
              type="file"
              accept=".jpg,.jpeg,.png"
              class="file-input"
              @change="handleCoverChange"
            />
            <div v-if="fieldErrors.cover" class="field-error">{{ fieldErrors.cover }}</div>
            <span class="field-hint">
              Định dạng jpg, jpeg, png; dung lượng tối đa 2MB.
              <template v-if="isEdit">Bỏ trống để giữ ảnh bìa hiện tại.</template>
            </span>

            <div v-if="activeCoverPreview" class="cover-preview-box">
              <img :src="activeCoverPreview" alt="Xem trước ảnh bìa" class="cover-preview-img" />
              <div class="cover-preview-meta">
                <strong v-if="coverFile">{{ coverFile.name }}</strong>
                <strong v-else>Ảnh bìa hiện tại</strong>
                <span v-if="coverFile" class="field-hint">
                  Ảnh mới · {{ formatFileSize(coverFile.size) }}
                </span>
                <span v-else class="field-hint">{{ existingCover }}</span>
                <button
                  v-if="coverFile"
                  type="button"
                  class="btn btn-sm"
                  style="align-self: flex-start; margin-top: 4px"
                  @click="clearSelectedCover"
                >
                  Bỏ chọn ảnh mới
                </button>
              </div>
            </div>
          </div>

          <!-- 10. Mô tả -->
          <div class="field-group span-2">
            <label class="field-label" for="book-description">Mô tả</label>
            <textarea
              id="book-description"
              v-model="form.description"
              class="input textarea-input"
              :class="{ 'has-error': Boolean(fieldErrors.description) }"
              rows="4"
              placeholder="Tóm tắt nội dung hoặc ghi chú về đầu sách..."
            ></textarea>
            <div v-if="fieldErrors.description" class="field-error">{{ fieldErrors.description }}</div>
            <span class="field-hint">Tối đa 2000 ký tự ({{ form.description.length }} / 2000).</span>
          </div>
        </div>

        <div class="form-actions">
          <RouterLink class="btn" to="/admin/books">Hủy</RouterLink>
          <button type="submit" class="btn btn-primary" :disabled="submitting">
            {{ submitting ? 'Đang kiểm tra...' : 'Xác nhận' }}
          </button>
        </div>
      </form>
    </section>

    <!-- Bước 2: XÁC NHẬN THÔNG TIN -->
    <section v-else-if="step === 2" class="card">
      <h2 class="card-title">2. Xác nhận thông tin</h2>

      <div class="alert alert-info">
        Vui lòng kiểm tra kỹ thông tin đầu sách bên dưới trước khi bấm
        <strong>{{ isEdit ? 'Cập nhật' : 'Đăng ký' }}</strong>.
      </div>

      <dl class="review-list">
        <div class="review-row">
          <dt>Thể loại</dt>
          <dd class="review-strong">{{ selectedCategoryLabel }}</dd>
        </div>
        <div class="review-row">
          <dt>ISBN</dt>
          <dd>
            <span v-if="form.isbn" class="code-pill">{{ form.isbn }}</span>
            <span v-else class="muted">—</span>
          </dd>
        </div>
        <div class="review-row">
          <dt>Tên sách</dt>
          <dd class="review-strong">{{ form.name }}</dd>
        </div>
        <div class="review-row">
          <dt>Tác giả</dt>
          <dd>{{ form.author }}</dd>
        </div>
        <div class="review-row">
          <dt>Nhà xuất bản</dt>
          <dd>{{ form.publisher || '—' }}</dd>
        </div>
        <div class="review-row">
          <dt>Năm xuất bản</dt>
          <dd>{{ form.publish_year || '—' }}</dd>
        </div>
        <div class="review-row">
          <dt>Vị trí kệ</dt>
          <dd>{{ form.shelf || '—' }}</dd>
        </div>
        <div class="review-row">
          <dt>Số lượng</dt>
          <dd><span class="badge badge-primary">{{ form.quantity }} cuốn</span></dd>
        </div>
        <div class="review-row">
          <dt>Ảnh bìa</dt>
          <dd>
            <div v-if="activeCoverPreview" class="review-cover">
              <img :src="activeCoverPreview" alt="Ảnh bìa xác nhận" class="cover-preview-img" />
              <div class="cover-preview-meta">
                <span v-if="coverFile">
                  {{ coverFile.name }} ({{ formatFileSize(coverFile.size) }})
                </span>
                <span v-else class="muted">Giữ ảnh bìa hiện tại ({{ existingCover }})</span>
              </div>
            </div>
            <span v-else class="muted">Không có</span>
          </dd>
        </div>
        <div class="review-row">
          <dt>Mô tả</dt>
          <dd class="review-desc">{{ form.description || '—' }}</dd>
        </div>
      </dl>

      <div class="form-actions">
        <button type="button" class="btn" :disabled="submitting" @click="handleBackToInput">
          Sửa lại
        </button>
        <button type="button" class="btn btn-primary" :disabled="submitting" @click="handleSubmitSave">
          {{
            submitting
              ? isEdit
                ? 'Đang cập nhật...'
                : 'Đang đăng ký...'
              : isEdit
                ? 'Cập nhật'
                : 'Đăng ký'
          }}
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

      <h2 class="done-title">
        {{ isEdit ? 'Bạn đã cập nhật thành công sách.' : 'Bạn đã đăng ký thành công sách.' }}
      </h2>

      <div v-if="savedBook" class="done-summary">
        <img
          v-if="savedBook.cover"
          :src="bookCoverUrl(savedBook.cover)"
          :alt="savedBook.name"
          class="done-cover"
        />
        <div class="done-meta">
          <strong>{{ savedBook.name }}</strong>
          <span>{{ savedBook.author }} · {{ savedBook.category_name }}</span>
          <div class="done-badges">
            <span v-if="savedBook.isbn" class="code-pill">ISBN {{ savedBook.isbn }}</span>
            <span v-if="savedBook.shelf" class="badge">Kệ {{ savedBook.shelf }}</span>
            <span class="badge badge-success">Tổng {{ savedBook.quantity }} cuốn</span>
          </div>
        </div>
      </div>

      <div class="done-actions">
        <RouterLink class="btn btn-primary" to="/admin/books">Xem danh sách sách</RouterLink>
        <button v-if="isEdit" type="button" class="btn" @click="handleContinueEditing">
          Tiếp tục sửa
        </button>
        <button v-else type="button" class="btn" @click="handleCreateAnother">
          Đăng ký thêm sách
        </button>
        <RouterLink class="btn" to="/admin">Trở về trang chủ admin</RouterLink>
      </div>
    </section>
  </div>
</template>

<style scoped>
.book-form-wrap {
  max-width: 880px;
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

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 2px 18px;
}

.span-2 {
  grid-column: 1 / -1;
}

.textarea-input {
  height: auto;
  padding: 10px 12px;
  resize: vertical;
  line-height: 1.5;
}

.file-input {
  font: inherit;
  font-size: 13px;
  padding: 7px 10px;
  border: 1px dashed var(--border-strong);
  border-radius: var(--radius-sm);
  background: var(--surface-muted);
  cursor: pointer;
}

.cover-preview-box,
.review-cover {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-top: 8px;
  padding: 10px;
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  background: var(--surface-muted);
}

.review-cover {
  margin-top: 0;
}

.cover-preview-img {
  width: 56px;
  height: 76px;
  object-fit: cover;
  border-radius: 6px;
  border: 1px solid var(--border);
  background: #fff;
  flex: none;
}

.cover-preview-meta {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
  font-size: 13px;
  word-break: break-word;
}

.form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 16px;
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
  margin: 0 0 18px;
  font-size: 19px;
  font-weight: 700;
  color: var(--text);
}

.done-summary {
  display: inline-flex;
  align-items: center;
  gap: 14px;
  text-align: left;
  padding: 14px 18px;
  margin-bottom: 24px;
  border-radius: var(--radius-md);
  background: var(--surface-muted);
  border: 1px solid var(--border);
  max-width: 100%;
}

.done-cover {
  width: 56px;
  height: 76px;
  object-fit: cover;
  border-radius: 6px;
  border: 1px solid var(--border);
  flex: none;
}

.done-meta {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.done-meta span {
  font-size: 13px;
  color: var(--text-muted);
}

.done-badges {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  margin-top: 4px;
}

.done-actions {
  display: flex;
  justify-content: center;
  gap: 10px;
  flex-wrap: wrap;
}

@media (max-width: 680px) {
  .stepper,
  .form-grid {
    grid-template-columns: 1fr;
  }

  .span-2 {
    grid-column: auto;
  }

  .review-row {
    grid-template-columns: 1fr;
    gap: 4px;
  }
}
</style>
