<script setup>
import { computed, onMounted, ref } from 'vue';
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

// Chi tiết sách dạng mở rộng trực tiếp trong bảng (phạm vi BB — chưa làm popup/phóng to ảnh bìa NC).
const expandedBookId = ref(null);
const detailById = ref({});
const detailLoadingId = ref(null);
const detailErrorById = ref({});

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
  expandedBookId.value = null;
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

async function toggleDetail(item) {
  if (expandedBookId.value === item.id) {
    expandedBookId.value = null;
    return;
  }
  expandedBookId.value = item.id;
  detailErrorById.value = { ...detailErrorById.value, [item.id]: '' };
  detailLoadingId.value = item.id;
  try {
    const response = await api.get(
      '/app/controller/opac.php',
      { id: item.id },
      {
        skipUnauthorizedHandler: true,
        skipForbiddenHandler: true,
      }
    );
    if (response?.data) {
      detailById.value = { ...detailById.value, [item.id]: response.data };
    }
  } catch (err) {
    detailErrorById.value = {
      ...detailErrorById.value,
      [item.id]: err?.message || 'Không thể tải chi tiết sách.',
    };
  } finally {
    if (detailLoadingId.value === item.id) {
      detailLoadingId.value = null;
    }
  }
}

function activeDetail(item) {
  return detailById.value[item.id] || item;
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

onMounted(fetchCatalog);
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
          Tìm kiếm đầu sách hiện có trong thư viện. Để mượn sách, bạn đọc vui lòng mang thẻ tới quầy thủ thư.
        </p>
      </div>
    </div>

    <div v-if="errorMessage" class="alert alert-error" role="alert">{{ errorMessage }}</div>

    <!-- Bộ lọc tra cứu theo đặc tả No17 (BB) -->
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

    <!-- Danh sách sách tra cứu (chỉ đọc, phần BB) -->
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
            <template v-for="(item, index) in items" :key="item.id">
              <tr>
                <td class="muted-cell">{{ rowNumber(index) }}</td>
                <td>
                  <img
                    v-if="item.cover"
                    :src="bookCoverUrl(item.cover)"
                    :alt="`Ảnh bìa ${item.name}`"
                    class="cover-thumb"
                    loading="lazy"
                  />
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
                    :aria-expanded="expandedBookId === item.id"
                    @click="toggleDetail(item)"
                  >
                    {{ expandedBookId === item.id ? 'Thu gọn' : 'Chi tiết' }}
                  </button>
                </td>
              </tr>
              <tr v-if="expandedBookId === item.id" class="detail-row">
                <td colspan="9">
                  <div class="detail-panel">
                    <div v-if="detailLoadingId === item.id" class="field-hint">
                      Đang tải thông tin chi tiết sách...
                    </div>
                    <div v-else-if="detailErrorById[item.id]" class="field-error">
                      {{ detailErrorById[item.id] }}
                    </div>
                    <dl v-else class="detail-grid">
                      <div>
                        <dt>ISBN</dt>
                        <dd>{{ activeDetail(item).isbn || '—' }}</dd>
                      </div>
                      <div>
                        <dt>Thể loại</dt>
                        <dd>{{ activeDetail(item).category_name }} ({{ activeDetail(item).category_code }})</dd>
                      </div>
                      <div>
                        <dt>NXB / năm xuất bản</dt>
                        <dd>{{ formatPublisherYear(activeDetail(item)) }}</dd>
                      </div>
                      <div>
                        <dt>Vị trí kệ</dt>
                        <dd>{{ activeDetail(item).shelf || '—' }}</dd>
                      </div>
                      <div>
                        <dt>Tồn kho hiện tại</dt>
                        <dd>
                          Còn {{ activeDetail(item).available_count }} / {{ activeDetail(item).quantity }} cuốn
                          (đang mượn {{ activeDetail(item).borrowed_count }})
                          <template v-if="activeDetail(item).available_count === 0 && activeDetail(item).expected_return_date">
                            · Dự kiến có lại: {{ activeDetail(item).expected_return_date }}
                          </template>
                        </dd>
                      </div>
                      <div class="detail-desc">
                        <dt>Mô tả</dt>
                        <dd>{{ activeDetail(item).description || 'Chưa có mô tả chi tiết.' }}</dd>
                      </div>
                    </dl>
                  </div>
                </td>
              </tr>
            </template>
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

.check-option {
  display: inline-flex;
  align-items: center;
  gap: 8px;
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

.cover-thumb {
  width: 44px;
  height: 60px;
  object-fit: cover;
  display: block;
  border-radius: 6px;
  border: 1px solid var(--border);
  background: var(--surface-muted);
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
  white-space: normal;
  line-height: 1.35;
}

.detail-row td {
  background: var(--surface-muted);
  padding: 14px 18px;
}

.detail-panel {
  border-left: 3px solid var(--primary);
  padding-left: 14px;
}

.detail-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
  gap: 10px 18px;
  margin: 0;
}

.detail-grid dt {
  font-size: 12px;
  font-weight: 600;
  color: var(--text-muted);
  margin-bottom: 2px;
}

.detail-grid dd {
  margin: 0;
  font-size: 13.5px;
  color: var(--text);
}

.detail-desc {
  grid-column: 1 / -1;
}

.detail-desc dd {
  white-space: pre-wrap;
  line-height: 1.5;
}

.empty-cell {
  text-align: center;
  padding: 32px 16px;
  color: var(--text-muted);
}

@media (max-width: 900px) {
  .filter-grid {
    grid-template-columns: 1fr;
  }
}
</style>
