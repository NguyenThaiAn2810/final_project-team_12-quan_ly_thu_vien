<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import api, { bookCoverUrl } from '@/services/api';

const categories = ref([]);
const categoryId = ref('');
const keyword = ref('');
const availability = ref('all');

const appliedCategoryId = ref('');
const appliedKeyword = ref('');
const appliedAvailability = ref('all');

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
const errorMessage = ref('');

// NC No17: Popup chi tiết sách (fetch GET opac.php?id=...) và popup xem ảnh bìa cỡ lớn.
const detailBook = ref(null);
const detailLoading = ref(false);
const detailError = ref('');
let detailRequestSeq = 0;

const previewBook = ref(null);
const previewImageError = ref(false);

const availabilityLabels = {
  all: 'Tất cả',
  available: 'Chỉ sách còn có thể mượn',
  out_of_stock: 'Hết sách',
};

const hasAnyFilter = computed(() => {
  return Boolean(
    categoryId.value ||
      keyword.value.trim() ||
      availability.value !== 'all' ||
      appliedCategoryId.value ||
      appliedKeyword.value ||
      appliedAvailability.value !== 'all'
  );
});

const appliedCategoryLabel = computed(() => {
  if (!appliedCategoryId.value) return '';
  const found = categories.value.find((c) => String(c.id) === String(appliedCategoryId.value));
  return found ? found.name : '';
});

const appliedAvailabilityLabel = computed(() => {
  if (appliedAvailability.value === 'all') return '';
  return availabilityLabels[appliedAvailability.value] || '';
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

function formatPublisherYear(item) {
  const parts = [];
  if (item.publisher) parts.push(item.publisher);
  if (item.publish_year) parts.push(String(item.publish_year));
  return parts.length > 0 ? parts.join(', ') : '—';
}

async function fetchCatalog() {
  loading.value = true;
  errorMessage.value = '';
  try {
    const params = {
      q: appliedKeyword.value,
      category_id: appliedCategoryId.value,
      availability: appliedAvailability.value,
      page: page.value,
      per_page: perPage.value,
    };

    const response = await api.get('/app/controller/opac.php', params, {
      skipUnauthorizedHandler: true,
      skipForbiddenHandler: true,
    });
    const data = response?.data || {};
    items.value = Array.isArray(data.items) ? data.items : [];
    if (Array.isArray(data.categories)) {
      categories.value = data.categories;
    }
    pagination.value = data.pagination || {
      page: page.value,
      per_page: perPage.value,
      total: items.value.length,
      total_pages: 1,
    };
  } catch (err) {
    items.value = [];
    errorMessage.value = err?.message || 'Không thể tải danh mục tra cứu sách.';
  } finally {
    loading.value = false;
  }
}

async function openDetailModal(item) {
  const seq = ++detailRequestSeq;
  detailBook.value = { ...item };
  detailError.value = '';
  detailLoading.value = true;

  try {
    const response = await api.get(
      '/app/controller/opac.php',
      { id: item.id },
      {
        skipUnauthorizedHandler: true,
        skipForbiddenHandler: true,
      }
    );
    if (seq !== detailRequestSeq || !detailBook.value) return;
    if (response?.data) {
      detailBook.value = response.data;
    }
  } catch (err) {
    if (seq !== detailRequestSeq || !detailBook.value) return;
    detailError.value = err?.message || 'Không thể tải đầy đủ thông tin chi tiết sách.';
  } finally {
    if (seq === detailRequestSeq) {
      detailLoading.value = false;
    }
  }
}

function closeDetailModal() {
  detailRequestSeq += 1;
  detailBook.value = null;
  detailLoading.value = false;
  detailError.value = '';
}

function openCoverPreview(book) {
  if (!book?.cover) return;
  previewImageError.value = false;
  previewBook.value = book;
}

function closeCoverPreview() {
  previewBook.value = null;
  previewImageError.value = false;
}

function handleKeydown(event) {
  if (event.key !== 'Escape') return;
  if (previewBook.value) {
    closeCoverPreview();
  } else if (detailBook.value) {
    closeDetailModal();
  }
}

function handleSearch() {
  appliedCategoryId.value = categoryId.value;
  appliedKeyword.value = keyword.value.trim();
  appliedAvailability.value = availability.value;
  page.value = 1;
  fetchCatalog();
}

function handleResetFilter() {
  categoryId.value = '';
  keyword.value = '';
  availability.value = 'all';
  appliedCategoryId.value = '';
  appliedKeyword.value = '';
  appliedAvailability.value = 'all';
  page.value = 1;
  fetchCatalog();
}

function handlePerPageChange() {
  page.value = 1;
  fetchCatalog();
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
  fetchCatalog();
}

onMounted(() => {
  fetchCatalog();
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
          <span>Tra cứu công khai</span>
          <span>/</span>
          <span>Danh mục sách</span>
        </div>
        <h1 class="page-title">Tra cứu sách</h1>
        <p class="page-subtitle">
          Tìm kiếm đầu sách hiện có trong thư viện. Bấm tên sách để xem chi tiết hoặc bấm ảnh bìa để xem cỡ lớn. Để mượn sách, bạn đọc vui lòng mang thẻ tới quầy thủ thư.
        </p>
      </div>
    </div>

    <div v-if="errorMessage" class="alert alert-error" role="alert">{{ errorMessage }}</div>

    <!-- Bộ lọc tra cứu theo đặc tả No17 -->
    <section class="card filter-card">
      <form class="filter-form" @submit.prevent="handleSearch">
        <div class="filter-grid">
          <div class="filter-field">
            <label class="field-label" for="opac-category">Thể loại</label>
            <select id="opac-category" v-model="categoryId" class="select">
              <option value="">-- Tất cả thể loại --</option>
              <option v-for="cat in categories" :key="cat.id" :value="String(cat.id)">
                {{ cat.name }} ({{ cat.code }})
              </option>
            </select>
          </div>

          <div class="filter-field">
            <label class="field-label" for="opac-keyword">Từ khóa</label>
            <div class="search-input-wrap">
              <svg class="search-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path
                  fill-rule="evenodd"
                  d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z"
                  clip-rule="evenodd"
                />
              </svg>
              <input
                id="opac-keyword"
                v-model="keyword"
                type="text"
                class="input search-input"
                maxlength="100"
                placeholder="Tên sách, tác giả, ISBN hoặc nhà xuất bản..."
              />
            </div>
          </div>

          <div class="filter-field">
            <label class="field-label" for="opac-availability">Tình trạng</label>
            <select id="opac-availability" v-model="availability" class="select">
              <option value="all">Tất cả đầu sách</option>
              <option value="available">Chỉ sách còn có thể mượn</option>
              <option value="out_of_stock">Hết sách</option>
            </select>
          </div>
        </div>

        <div class="filter-bottom">
          <span class="field-hint">
            Sách đang được mượn một phần vẫn tính là còn có thể mượn.
          </span>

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

    <!-- Danh sách sách tra cứu (chỉ đọc — đầy đủ BB + NC) -->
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
          <span v-if="appliedAvailabilityLabel" class="filter-chip">
            Tình trạng: {{ appliedAvailabilityLabel }}
          </span>
        </div>

        <label class="per-page-control" for="opac-per-page">
          <span>Hiển thị</span>
          <select
            id="opac-per-page"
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
              <th>NXB / năm</th>
              <th style="width: 96px">Vị trí kệ</th>
              <th style="width: 220px">Tình trạng</th>
              <th style="width: 96px">Chi tiết</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading && items.length === 0">
              <td colspan="9" class="empty-cell">Đang tải danh mục sách...</td>
            </tr>
            <tr v-else-if="items.length === 0">
              <td colspan="9" class="empty-cell">Không tìm thấy đầu sách nào phù hợp.</td>
            </tr>
            <tr v-for="(item, index) in items" :key="item.id">
              <td class="muted-cell">{{ rowNumber(index) }}</td>
              <td>
                <button
                  v-if="item.cover"
                  type="button"
                  class="cover-thumb-btn"
                  :title="`Xem ảnh bìa cỡ lớn: ${item.name}`"
                  :aria-label="`Xem ảnh bìa cỡ lớn: ${item.name}`"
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
                <button
                  type="button"
                  class="book-title-link"
                  :title="`Xem chi tiết sách: ${item.name}`"
                  @click="openDetailModal(item)"
                >
                  {{ item.name }}
                </button>
                <div v-if="item.isbn" class="book-isbn">ISBN {{ item.isbn }}</div>
              </td>
              <td>{{ item.author }}</td>
              <td>{{ item.category_name }}</td>
              <td>{{ formatPublisherYear(item) }}</td>
              <td class="nowrap-cell">{{ item.shelf || '—' }}</td>
              <td>
                <span v-if="item.available_count > 0" class="badge badge-success">
                  Còn {{ item.available_count }} / {{ item.quantity }}
                </span>
                <span v-else class="badge badge-out">
                  <template v-if="item.expected_return_date">
                    Hết — dự kiến có lại {{ item.expected_return_date }}
                  </template>
                  <template v-else>Hết</template>
                </span>
              </td>
              <td>
                <button
                  type="button"
                  class="btn btn-sm"
                  @click="openDetailModal(item)"
                >
                  Chi tiết
                </button>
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

    <!-- Popup CHI TIẾT SÁCH theo đặc tả No17 (NC) -->
    <div
      v-if="detailBook"
      class="modal-backdrop detail-modal-backdrop"
      role="dialog"
      aria-modal="true"
      aria-labelledby="opac-detail-title"
      @click.self="closeDetailModal"
    >
      <div class="modal-card detail-modal-card">
        <div class="modal-head">
          <h3 id="opac-detail-title">Chi tiết sách</h3>
          <button
            type="button"
            class="modal-close"
            aria-label="Đóng chi tiết sách"
            @click="closeDetailModal"
          >
            ×
          </button>
        </div>

        <div v-if="detailError" class="alert alert-error detail-alert" role="alert">
          <span>{{ detailError }}</span>
          <button
            type="button"
            class="btn btn-sm"
            :disabled="detailLoading"
            @click="openDetailModal(detailBook)"
          >
            Thử lại
          </button>
        </div>

        <div class="detail-modal-layout">
          <div class="detail-cover-col">
            <button
              v-if="detailBook.cover"
              type="button"
              class="detail-cover-btn"
              :title="`Phóng to ảnh bìa: ${detailBook.name}`"
              :aria-label="`Phóng to ảnh bìa: ${detailBook.name}`"
              @click="openCoverPreview(detailBook)"
            >
              <img
                :src="bookCoverUrl(detailBook.cover)"
                :alt="`Ảnh bìa ${detailBook.name}`"
                class="detail-cover-img"
              />
              <span class="detail-cover-hint">Bấm để xem ảnh lớn</span>
            </button>
            <div v-else class="detail-cover-empty" aria-label="Chưa có ảnh bìa">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" />
              </svg>
              <span>Chưa có ảnh bìa</span>
            </div>
          </div>

          <div class="detail-info-col">
            <div v-if="detailLoading" class="detail-loading-note" role="status">
              Đang cập nhật dữ liệu mới nhất...
            </div>

            <dl class="detail-dl">
              <div class="detail-item">
                <dt>Tên sách</dt>
                <dd class="detail-book-name">{{ detailBook.name }}</dd>
              </div>
              <div class="detail-item">
                <dt>Tác giả</dt>
                <dd>{{ detailBook.author || '—' }}</dd>
              </div>
              <div class="detail-item">
                <dt>ISBN</dt>
                <dd>{{ detailBook.isbn || '—' }}</dd>
              </div>
              <div class="detail-item">
                <dt>Thể loại</dt>
                <dd>
                  {{ detailBook.category_name }}
                  <span v-if="detailBook.category_code" class="muted-cell">
                    ({{ detailBook.category_code }})
                  </span>
                </dd>
              </div>
              <div class="detail-item">
                <dt>Nhà xuất bản</dt>
                <dd>{{ detailBook.publisher || '—' }}</dd>
              </div>
              <div class="detail-item">
                <dt>Năm xuất bản</dt>
                <dd>{{ detailBook.publish_year || '—' }}</dd>
              </div>
              <div class="detail-item">
                <dt>Vị trí kệ</dt>
                <dd>{{ detailBook.shelf || '—' }}</dd>
              </div>
              <div class="detail-item">
                <dt>Tình trạng</dt>
                <dd class="detail-status-dd">
                  <span v-if="detailBook.available_count > 0" class="badge badge-success">
                    Còn {{ detailBook.available_count }} / {{ detailBook.quantity }}
                  </span>
                  <span v-else class="badge badge-out">
                    <template v-if="detailBook.expected_return_date">
                      Hết — dự kiến có lại {{ detailBook.expected_return_date }}
                    </template>
                    <template v-else>Hết</template>
                  </span>
                  <span class="field-hint">
                    Đang mượn: {{ detailBook.borrowed_count ?? 0 }} cuốn
                  </span>
                </dd>
              </div>
              <div class="detail-item detail-item-full">
                <dt>Mô tả</dt>
                <dd class="detail-description">
                  {{ detailBook.description || 'Chưa có mô tả chi tiết.' }}
                </dd>
              </div>
            </dl>
          </div>
        </div>

        <div class="modal-actions detail-modal-actions">
          <button type="button" class="btn btn-primary" @click="closeDetailModal">Đóng</button>
        </div>
      </div>
    </div>

    <!-- Popup XEM ẢNH cỡ lớn theo đặc tả No17 (NC) -->
    <div
      v-if="previewBook"
      class="modal-backdrop lightbox-backdrop"
      role="dialog"
      aria-modal="true"
      aria-labelledby="opac-lightbox-title"
      @click.self="closeCoverPreview"
    >
      <div class="modal-card lightbox-card">
        <div class="modal-head">
          <h3 id="opac-lightbox-title">{{ previewBook.name }}</h3>
          <button
            type="button"
            class="modal-close"
            aria-label="Đóng xem ảnh"
            @click="closeCoverPreview"
          >
            ×
          </button>
        </div>
        <div class="lightbox-body">
          <p v-if="previewImageError" class="lightbox-error">
            Không thể tải ảnh bìa gốc của đầu sách này.
          </p>
          <img
            v-else
            :src="bookCoverUrl(previewBook.cover)"
            :alt="`Ảnh bìa cỡ lớn ${previewBook.name}`"
            class="lightbox-image"
            @error="previewImageError = true"
          />
        </div>
        <div class="modal-actions">
          <button type="button" class="btn btn-primary" @click="closeCoverPreview">Đóng</button>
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
  grid-template-columns: 240px minmax(0, 1fr) 230px;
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

.book-title-link {
  padding: 0;
  border: 0;
  background: transparent;
  text-align: left;
  font: inherit;
  font-weight: 600;
  color: var(--primary);
  cursor: pointer;
}

.book-title-link:hover {
  color: var(--primary-hover);
  text-decoration: underline;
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
  white-space: normal;
  line-height: 1.35;
}

.empty-cell {
  text-align: center;
  padding: 32px 16px;
  color: var(--text-muted);
}

/* Modal dùng chung cho popup chi tiết sách & lightbox ảnh bìa lớn */
.detail-modal-backdrop {
  z-index: 1000;
}

.lightbox-backdrop {
  z-index: 1100;
}

.modal-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 16px;
  padding-bottom: 12px;
  border-bottom: 1px solid var(--border);
}

.modal-head h3 {
  margin: 0;
  font-size: 17px;
  font-weight: 700;
  color: var(--text);
}

.modal-close {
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
  flex: none;
}

.modal-close:hover {
  background: var(--surface-muted);
  color: var(--text);
}

/* Popup chi tiết sách */
.detail-modal-card {
  max-width: 780px;
  max-height: 90vh;
  overflow-y: auto;
}

.detail-alert {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 14px;
}

.detail-modal-layout {
  display: grid;
  grid-template-columns: 184px minmax(0, 1fr);
  gap: 22px;
  align-items: start;
}

.detail-cover-col {
  display: flex;
  flex-direction: column;
  align-items: center;
}

.detail-cover-btn {
  width: 100%;
  padding: 8px;
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  background: var(--surface-muted);
  cursor: zoom-in;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.detail-cover-btn:hover {
  border-color: var(--primary);
  box-shadow: 0 4px 12px rgba(37, 99, 235, 0.16);
}

.detail-cover-img {
  width: 100%;
  aspect-ratio: 3 / 4;
  object-fit: cover;
  border-radius: 4px;
  display: block;
}

.detail-cover-hint {
  font-size: 12px;
  font-weight: 500;
  color: var(--primary);
}

.detail-cover-empty {
  width: 100%;
  aspect-ratio: 3 / 4;
  border-radius: var(--radius-md);
  border: 1px dashed var(--border-strong);
  background: var(--surface-muted);
  color: var(--text-muted);
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8px;
  font-size: 12.5px;
}

.detail-cover-empty svg {
  width: 34px;
  height: 34px;
  color: #94a3b8;
}

.detail-loading-note {
  font-size: 12.5px;
  color: var(--text-muted);
  margin-bottom: 10px;
}

.detail-dl {
  margin: 0;
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px 18px;
}

.detail-item dt {
  font-size: 12px;
  font-weight: 600;
  color: var(--text-muted);
  margin-bottom: 3px;
}

.detail-item dd {
  margin: 0;
  font-size: 14px;
  color: var(--text);
  word-break: break-word;
}

.detail-book-name {
  font-weight: 700;
  font-size: 15px;
}

.detail-status-dd {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 4px;
}

.detail-item-full {
  grid-column: 1 / -1;
  padding-top: 8px;
  border-top: 1px solid var(--border);
}

.detail-description {
  white-space: pre-wrap;
  line-height: 1.55;
}

.detail-modal-actions {
  margin-top: 20px;
  padding-top: 14px;
  border-top: 1px solid var(--border);
}

/* Lightbox xem ảnh bìa lớn */
.lightbox-card {
  max-width: 740px;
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
  min-height: 240px;
}

.lightbox-image {
  max-width: 100%;
  max-height: 70vh;
  object-fit: contain;
  display: block;
  border-radius: 4px;
}

.lightbox-error {
  margin: 0;
  font-size: 13.5px;
  color: var(--text-muted);
}

@media (max-width: 900px) {
  .filter-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 680px) {
  .detail-modal-layout {
    grid-template-columns: 1fr;
  }

  .detail-cover-col {
    max-width: 180px;
    margin: 0 auto;
    width: 100%;
  }

  .detail-dl {
    grid-template-columns: 1fr;
  }
}
</style>
