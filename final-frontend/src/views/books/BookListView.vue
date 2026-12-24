<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import api, { bookCoverUrl } from '@/services/api';

const categories = ref([]);
const categoryId = ref('');
const keyword = ref('');
const selectedStatuses = ref([]); // ['available', 'out_of_stock']

const appliedCategoryId = ref('');
const appliedKeyword = ref('');
const appliedStatuses = ref([]);

const page = ref(1);
const perPage = ref(10);

const items = ref([]);
const pagination = ref({
  page: 1,
  per_page: 10,
  total: 0,
  total_pages: 1,
});

const loading = ref(false);
const deleting = ref(false);
const deleteTarget = ref(null);
const previewBook = ref(null);
const errorMessage = ref('');
const successMessage = ref('');

const hasAnyFilter = computed(() => {
  return Boolean(
    categoryId.value ||
      keyword.value.trim() ||
      selectedStatuses.value.length > 0 ||
      appliedCategoryId.value ||
      appliedKeyword.value ||
      appliedStatuses.value.length > 0
  );
});

const appliedCategoryLabel = computed(() => {
  if (!appliedCategoryId.value) return '';
  const found = categories.value.find((c) => String(c.id) === String(appliedCategoryId.value));
  return found ? found.name : '';
});

const pageNumbers = computed(() => {
  const totalPages = pagination.value.total_pages || 1;
  const current = pagination.value.page || 1;

  if (totalPages <= 7) {
    return Array.from({ length: totalPages }, (_, i) => i + 1);
  }

  const pages = [1];
  const start = Math.max(2, current - 1);
  const end = Math.min(totalPages - 1, current + 1);

  if (start > 2) pages.push('...');
  for (let p = start; p <= end; p += 1) {
    pages.push(p);
  }
  if (end < totalPages - 1) pages.push('...');
  pages.push(totalPages);
  return pages;
});

function rowNumber(index) {
  return (pagination.value.page - 1) * pagination.value.per_page + index + 1;
}

async function fetchCategoryOptions() {
  try {
    const response = await api.get('/app/controller/categories.php', { action: 'options' });
    categories.value = Array.isArray(response?.data?.items) ? response.data.items : [];
  } catch {
    categories.value = [];
  }
}

async function fetchBooks() {
  loading.value = true;
  errorMessage.value = '';
  try {
    const params = {
      q: appliedKeyword.value,
      category_id: appliedCategoryId.value,
      page: page.value,
      per_page: perPage.value,
    };
    if (appliedStatuses.value.length > 0) {
      params.statuses = appliedStatuses.value.join(',');
    }

    const response = await api.get('/app/controller/books.php', params);
    const data = response?.data || {};
    items.value = Array.isArray(data.items) ? data.items : [];
    pagination.value = data.pagination || {
      page: page.value,
      per_page: perPage.value,
      total: items.value.length,
      total_pages: 1,
    };
  } catch (err) {
    items.value = [];
    errorMessage.value = err.message || 'Không thể tải danh sách sách.';
  } finally {
    loading.value = false;
  }
}

function handleSearch() {
  successMessage.value = '';
  appliedCategoryId.value = categoryId.value;
  appliedKeyword.value = keyword.value.trim();
  appliedStatuses.value = [...selectedStatuses.value];
  page.value = 1;
  fetchBooks();
}

function handleResetFilter() {
  categoryId.value = '';
  keyword.value = '';
  selectedStatuses.value = [];
  appliedCategoryId.value = '';
  appliedKeyword.value = '';
  appliedStatuses.value = [];
  successMessage.value = '';
  page.value = 1;
  fetchBooks();
}

function handlePerPageChange() {
  page.value = 1;
  fetchBooks();
}

function goToPage(targetPage) {
  if (
    typeof targetPage !== 'number' ||
    targetPage < 1 ||
    targetPage > pagination.value.total_pages ||
    targetPage === page.value
  ) {
    return;
  }
  page.value = targetPage;
  fetchBooks();
}

function openCoverPreview(item) {
  if (!item.cover) return;
  previewBook.value = item;
}

function closeCoverPreview() {
  previewBook.value = null;
}

function openDeleteModal(item) {
  errorMessage.value = '';
  successMessage.value = '';
  deleteTarget.value = item;
}

function closeDeleteModal() {
  if (deleting.value) return;
  deleteTarget.value = null;
}

async function confirmDelete() {
  if (!deleteTarget.value || deleting.value) return;

  const target = deleteTarget.value;
  deleting.value = true;
  errorMessage.value = '';
  successMessage.value = '';

  try {
    await api.delete('/app/controller/books.php', { id: target.id });
    deleteTarget.value = null;
    successMessage.value = `Đã xóa sách "${target.name}".`;

    if (items.value.length === 1 && page.value > 1) {
      page.value -= 1;
    }
    await fetchBooks();
  } catch (err) {
    deleteTarget.value = null;
    errorMessage.value = err.message || 'Không thể xóa sách.';
  } finally {
    deleting.value = false;
  }
}

function handleKeydown(event) {
  if (event.key === 'Escape') {
    if (previewBook.value) {
      closeCoverPreview();
    } else if (deleteTarget.value) {
      closeDeleteModal();
    }
  }
}

onMounted(() => {
  fetchCategoryOptions();
  fetchBooks();
  window.addEventListener('keydown', handleKeydown);
});

onBeforeUnmount(() => {
  window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
  <div>
    <div class="page-head">
      <div>
        <div class="breadcrumb">
          <RouterLink to="/admin">Trang chủ</RouterLink>
          <span>/</span>
          <span>Sách</span>
          <span>/</span>
          <span>Tìm kiếm</span>
        </div>
        <h1 class="page-title">Kho sách</h1>
        <p class="page-subtitle">
          Tìm kiếm đầu sách, theo dõi số cuốn đang được mượn và số cuốn còn lại trong kho.
        </p>
      </div>

      <RouterLink class="btn btn-primary" to="/admin/books/new">+ Thêm sách</RouterLink>
    </div>

    <div v-if="errorMessage" class="alert alert-error">{{ errorMessage }}</div>
    <div v-if="successMessage" class="alert alert-success">{{ successMessage }}</div>

    <!-- Bộ lọc tìm kiếm theo đặc tả No5 -->
    <section class="card filter-card">
      <form class="filter-form" @submit.prevent="handleSearch">
        <div class="filter-grid">
          <div class="filter-field">
            <label class="field-label" for="book-filter-category">Thể loại</label>
            <select id="book-filter-category" v-model="categoryId" class="select">
              <option value="">-- Tất cả thể loại --</option>
              <option v-for="cat in categories" :key="cat.id" :value="String(cat.id)">
                {{ cat.name }} ({{ cat.code }})
              </option>
            </select>
          </div>

          <div class="filter-field filter-keyword">
            <label class="field-label" for="book-filter-keyword">Từ khóa</label>
            <div class="search-input-wrap">
              <svg class="search-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path
                  fill-rule="evenodd"
                  d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z"
                  clip-rule="evenodd"
                />
              </svg>
              <input
                id="book-filter-keyword"
                v-model="keyword"
                type="text"
                class="input search-input"
                maxlength="100"
                placeholder="Tên sách, tác giả, ISBN hoặc nhà xuất bản..."
              />
            </div>
          </div>
        </div>

        <div class="filter-bottom">
          <div class="status-group" role="group" aria-label="Tình trạng tồn kho">
            <span class="field-label">Tình trạng:</span>
            <label class="check-option">
              <input v-model="selectedStatuses" type="checkbox" value="available" />
              <span>Còn sách</span>
            </label>
            <label class="check-option">
              <input v-model="selectedStatuses" type="checkbox" value="out_of_stock" />
              <span>Hết sách (đang được mượn hết)</span>
            </label>
          </div>

          <div class="filter-actions">
            <button type="submit" class="btn btn-primary" :disabled="loading">
              {{ loading ? 'Đang tìm...' : 'Tìm kiếm' }}
            </button>
            <button
              v-if="hasAnyFilter"
              type="button"
              class="btn"
              :disabled="loading"
              @click="handleResetFilter"
            >
              Đặt lại
            </button>
          </div>
        </div>
      </form>
    </section>

    <!-- Bảng danh sách sách -->
    <section class="card">
      <div class="table-toolbar">
        <div class="result-summary">
          <span class="result-label">Số sách tìm thấy:</span>
          <span class="badge badge-primary">{{ pagination.total }}</span>
          <span v-if="appliedCategoryLabel" class="filter-chip">
            Thể loại: {{ appliedCategoryLabel }}
          </span>
          <span v-if="appliedKeyword" class="filter-chip">
            Từ khóa: “{{ appliedKeyword }}”
          </span>
        </div>

        <label class="per-page-control" for="book-per-page">
          <span>Hiển thị</span>
          <select
            id="book-per-page"
            v-model.number="perPage"
            class="select per-page-select"
            :disabled="loading"
            @change="handlePerPageChange"
          >
            <option :value="10">10 dòng / trang</option>
            <option :value="20">20 dòng / trang</option>
          </select>
        </label>
      </div>

      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th style="width: 56px">STT</th>
              <th style="width: 72px">Ảnh bìa</th>
              <th>Tên sách</th>
              <th>Tác giả</th>
              <th>Thể loại</th>
              <th style="width: 90px">Vị trí</th>
              <th style="width: 84px" class="text-center">Số lượng</th>
              <th style="width: 96px" class="text-center">Đang mượn</th>
              <th style="width: 96px" class="text-center">Còn lại</th>
              <th style="width: 152px" class="text-right">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading && items.length === 0">
              <td colspan="10" class="empty-cell">Đang tải danh sách sách...</td>
            </tr>
            <tr v-else-if="items.length === 0">
              <td colspan="10" class="empty-cell">Không tìm thấy đầu sách nào phù hợp.</td>
            </tr>
            <tr v-for="(item, index) in items" :key="item.id">
              <td class="muted-cell">{{ rowNumber(index) }}</td>
              <td>
                <button
                  v-if="item.cover"
                  type="button"
                  class="cover-thumb-btn"
                  :title="`Xem ảnh bìa: ${item.name}`"
                  @click="openCoverPreview(item)"
                >
                  <img
                    :src="bookCoverUrl(item.cover)"
                    :alt="`Ảnh bìa ${item.name}`"
                    class="cover-thumb"
                    loading="lazy"
                  />
                </button>
                <div v-else class="cover-empty" aria-label="Chưa có ảnh bìa">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" />
                  </svg>
                </div>
              </td>
              <td>
                <div class="book-title">{{ item.name }}</div>
                <div v-if="item.isbn" class="book-isbn">ISBN {{ item.isbn }}</div>
              </td>
              <td>{{ item.author }}</td>
              <td>{{ item.category_name }}</td>
              <td class="nowrap-cell">{{ item.shelf || '—' }}</td>
              <td class="text-center">{{ item.quantity }}</td>
              <td class="text-center">{{ item.borrowed_count }}</td>
              <td class="text-center">
                <span v-if="item.available_count > 0" class="badge badge-success">
                  Còn {{ item.available_count }}
                </span>
                <span v-else class="badge badge-out">Hết</span>
              </td>
              <td class="text-right">
                <div class="action-group">
                  <RouterLink class="btn btn-sm" :to="`/admin/books/${item.id}/edit`">Sửa</RouterLink>
                  <button
                    type="button"
                    class="btn btn-danger-outline btn-sm"
                    :disabled="deleting"
                    @click="openDeleteModal(item)"
                  >
                    Xóa
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="pagination.total_pages > 1" class="pager">
        <span class="pager-info">
          Trang {{ pagination.page }} / {{ pagination.total_pages }} · Tổng {{ pagination.total }} sách
        </span>
        <div class="pager-buttons">
          <button
            type="button"
            class="btn btn-sm"
            :disabled="loading || pagination.page <= 1"
            @click="goToPage(pagination.page - 1)"
          >
            Trước
          </button>

          <template v-for="(p, idx) in pageNumbers" :key="`${p}-${idx}`">
            <span v-if="p === '...'" class="pager-ellipsis">…</span>
            <button
              v-else
              type="button"
              class="btn btn-sm"
              :class="{ active: p === pagination.page }"
              :disabled="loading"
              @click="goToPage(p)"
            >
              {{ p }}
            </button>
          </template>

          <button
            type="button"
            class="btn btn-sm"
            :disabled="loading || pagination.page >= pagination.total_pages"
            @click="goToPage(pagination.page + 1)"
          >
            Sau
          </button>
        </div>
      </div>
    </section>

    <!-- Popup XEM ẢNH cỡ lớn theo đặc tả No5 -->
    <div
      v-if="previewBook"
      class="modal-backdrop"
      role="dialog"
      aria-modal="true"
      aria-labelledby="cover-lightbox-title"
      @click.self="closeCoverPreview"
    >
      <div class="modal-card lightbox-card">
        <div class="lightbox-head">
          <h3 id="cover-lightbox-title">{{ previewBook.name }}</h3>
          <button
            type="button"
            class="lightbox-close"
            aria-label="Đóng xem ảnh"
            @click="closeCoverPreview"
          >
            ×
          </button>
        </div>
        <div class="lightbox-body">
          <img
            :src="bookCoverUrl(previewBook.cover)"
            :alt="`Ảnh bìa gốc ${previewBook.name}`"
            class="lightbox-image"
          />
        </div>
        <div class="modal-actions">
          <button type="button" class="btn btn-primary" @click="closeCoverPreview">Đóng</button>
        </div>
      </div>
    </div>

    <!-- Hộp thoại xác nhận xóa sách theo đặc tả No5 -->
    <div
      v-if="deleteTarget"
      class="modal-backdrop"
      role="dialog"
      aria-modal="true"
      aria-labelledby="delete-book-modal-title"
      @click.self="closeDeleteModal"
    >
      <div class="modal-card">
        <h3 id="delete-book-modal-title">Xác nhận xóa sách</h3>
        <p>
          Bạn có chắc chắn muốn xóa sách
          <strong>
            {{ deleteTarget.name
            }}<template v-if="deleteTarget.isbn"> (ISBN {{ deleteTarget.isbn }})</template>
          </strong>?
        </p>
        <div class="modal-actions">
          <button type="button" class="btn" :disabled="deleting" @click="closeDeleteModal">
            Cancel
          </button>
          <button type="button" class="btn btn-danger" :disabled="deleting" @click="confirmDelete">
            {{ deleting ? 'Đang xóa...' : 'OK' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.filter-card {
  padding: 18px 20px;
}

.filter-form {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.filter-grid {
  display: grid;
  grid-template-columns: 260px minmax(0, 1fr);
  gap: 14px;
}

.filter-field {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.search-input-wrap {
  position: relative;
}

.search-icon {
  position: absolute;
  left: 12px;
  top: 50%;
  transform: translateY(-50%);
  width: 17px;
  height: 17px;
  color: var(--text-muted);
  pointer-events: none;
}

.search-input {
  padding-left: 38px;
}

.filter-bottom {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  flex-wrap: wrap;
  padding-top: 4px;
}

.status-group {
  display: flex;
  align-items: center;
  gap: 16px;
  flex-wrap: wrap;
}

.check-option {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 13.5px;
  color: var(--text-secondary);
  cursor: pointer;
}

.check-option input[type="checkbox"] {
  width: 16px;
  height: 16px;
  accent-color: var(--primary);
  cursor: pointer;
}

.filter-actions {
  display: flex;
  align-items: center;
  gap: 8px;
}

.table-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
  margin-bottom: 14px;
}

.result-summary {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.result-label {
  font-size: 14px;
  font-weight: 600;
  color: var(--text);
}

.filter-chip {
  font-size: 12.5px;
  color: var(--text-muted);
}

.per-page-control {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  color: var(--text-muted);
}

.per-page-select {
  width: auto;
  height: 34px;
  font-size: 13px;
}

.cover-thumb-btn {
  padding: 0;
  border: 1px solid var(--border);
  border-radius: 6px;
  overflow: hidden;
  background: var(--surface-muted);
  display: inline-flex;
  cursor: zoom-in;
  transition: transform 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
}

.cover-thumb-btn:hover {
  border-color: var(--primary);
  box-shadow: 0 2px 8px rgba(37, 99, 235, 0.2);
  transform: scale(1.03);
}

.cover-thumb {
  width: 44px;
  height: 60px;
  object-fit: cover;
  display: block;
}

.cover-empty {
  width: 44px;
  height: 60px;
  border-radius: 6px;
  border: 1px dashed var(--border-strong);
  background: var(--surface-muted);
  color: #94a3b8;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.cover-empty svg {
  width: 20px;
  height: 20px;
}

.book-title {
  font-weight: 600;
  color: var(--text);
}

.book-isbn {
  font-size: 12px;
  color: var(--text-muted);
  margin-top: 2px;
}

.nowrap-cell {
  white-space: nowrap;
}

.muted-cell {
  color: var(--text-muted);
}

.badge-out {
  background: #f1f5f9;
  border-color: #cbd5e1;
  color: #475569;
}

.empty-cell {
  text-align: center;
  padding: 32px 16px;
  color: var(--text-muted);
}

.action-group {
  display: inline-flex;
  align-items: center;
  justify-content: flex-end;
  gap: 8px;
  white-space: nowrap;
}

.lightbox-card {
  max-width: 720px;
}

.lightbox-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 14px;
}

.lightbox-head h3 {
  margin: 0;
  font-size: 16px;
}

.lightbox-close {
  width: 32px;
  height: 32px;
  border-radius: 6px;
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text-secondary);
  font-size: 20px;
  line-height: 1;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.lightbox-close:hover {
  background: var(--surface-muted);
  color: var(--text);
}

.lightbox-body {
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--surface-muted);
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  padding: 12px;
  margin-bottom: 16px;
  min-height: 220px;
}

.lightbox-image {
  max-width: 100%;
  max-height: 68vh;
  object-fit: contain;
  display: block;
  border-radius: 4px;
}

@media (max-width: 720px) {
  .filter-grid {
    grid-template-columns: 1fr;
  }
}
</style>
