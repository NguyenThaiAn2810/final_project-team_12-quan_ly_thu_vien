<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import api from '@/services/api';

const keyword = ref('');
const appliedKeyword = ref('');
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
const errorMessage = ref('');
const successMessage = ref('');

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

async function fetchCategories() {
  loading.value = true;
  errorMessage.value = '';
  try {
    const response = await api.get('/app/controller/categories.php', {
      q: appliedKeyword.value,
      page: page.value,
      per_page: perPage.value,
    });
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
    errorMessage.value = err.message || 'Không thể tải danh sách thể loại.';
  } finally {
    loading.value = false;
  }
}

function handleSearch() {
  successMessage.value = '';
  appliedKeyword.value = keyword.value.trim();
  page.value = 1;
  fetchCategories();
}

function handleResetFilter() {
  keyword.value = '';
  appliedKeyword.value = '';
  successMessage.value = '';
  page.value = 1;
  fetchCategories();
}

function handlePerPageChange() {
  page.value = 1;
  fetchCategories();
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
  fetchCategories();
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
    await api.delete('/app/controller/categories.php', { id: target.id });
    deleteTarget.value = null;
    successMessage.value = `Đã xóa thể loại "${target.code} - ${target.name}".`;

    if (items.value.length === 1 && page.value > 1) {
      page.value -= 1;
    }
    await fetchCategories();
  } catch (err) {
    deleteTarget.value = null;
    errorMessage.value = err.message || 'Không thể xóa thể loại.';
  } finally {
    deleting.value = false;
  }
}

function handleKeydown(event) {
  if (event.key === 'Escape' && deleteTarget.value) {
    closeDeleteModal();
  }
}

onMounted(() => {
  fetchCategories();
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
          <span>Thể loại</span>
          <span>/</span>
          <span>Tìm kiếm</span>
        </div>
        <h1 class="page-title">Thể loại sách</h1>
        <p class="page-subtitle">Tra cứu, lọc theo mã hoặc tên và quản lý danh mục thể loại.</p>
      </div>

      <RouterLink class="btn btn-primary" to="/admin/categories/new">
        + Thêm thể loại
      </RouterLink>
    </div>

    <div v-if="errorMessage" class="alert alert-error">{{ errorMessage }}</div>
    <div v-if="successMessage" class="alert alert-success">{{ successMessage }}</div>

    <!-- Thanh tìm kiếm -->
    <section class="card search-card">
      <form class="search-bar" @submit.prevent="handleSearch">
        <div class="search-input-wrap">
          <svg class="search-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path
              fill-rule="evenodd"
              d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z"
              clip-rule="evenodd"
            />
          </svg>
          <input
            id="cat-keyword"
            v-model="keyword"
            type="text"
            class="input search-input"
            maxlength="100"
            aria-label="Từ khóa tìm kiếm thể loại"
            placeholder="Nhập từ khóa theo mã hoặc tên thể loại..."
          />
        </div>
        <button type="submit" class="btn btn-primary" :disabled="loading">
          {{ loading ? 'Đang tìm...' : 'Tìm kiếm' }}
        </button>
        <button
          v-if="keyword || appliedKeyword"
          type="button"
          class="btn"
          :disabled="loading"
          @click="handleResetFilter"
        >
          Đặt lại
        </button>
      </form>
    </section>

    <!-- Bảng kết quả -->
    <section class="card">
      <div class="table-toolbar">
        <div class="result-summary">
          <span class="result-label">Số thể loại tìm thấy:</span>
          <span class="badge badge-primary">{{ pagination.total }}</span>
          <span v-if="appliedKeyword" class="filter-chip">
            Từ khóa: “{{ appliedKeyword }}”
          </span>
        </div>

        <label class="per-page-control" for="cat-per-page">
          <span>Hiển thị</span>
          <select
            id="cat-per-page"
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
              <th style="width: 68px">STT</th>
              <th style="width: 130px">Mã</th>
              <th>Tên thể loại</th>
              <th style="width: 110px" class="text-center">Thứ tự</th>
              <th style="width: 140px" class="text-center">Số đầu sách</th>
              <th style="width: 160px" class="text-right">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading && items.length === 0">
              <td colspan="6" class="empty-cell">Đang tải danh sách thể loại...</td>
            </tr>
            <tr v-else-if="items.length === 0">
              <td colspan="6" class="empty-cell">Không tìm thấy thể loại nào phù hợp.</td>
            </tr>
            <tr v-for="(item, index) in items" :key="item.id">
              <td class="muted-cell">{{ rowNumber(index) }}</td>
              <td><span class="code-pill">{{ item.code }}</span></td>
              <td class="name-cell">{{ item.name }}</td>
              <td class="text-center">{{ item.sort_order }}</td>
              <td class="text-center">
                <span class="badge" :class="{ 'badge-primary': item.book_count > 0 }">
                  {{ item.book_count }} đầu sách
                </span>
              </td>
              <td class="text-right">
                <div class="action-group">
                  <RouterLink class="btn btn-sm" :to="`/admin/categories/${item.id}/edit`">Sửa</RouterLink>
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
          Trang {{ pagination.page }} / {{ pagination.total_pages }} · Tổng {{ pagination.total }} thể loại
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

    <!-- Hộp thoại xác nhận xóa theo đặc tả No2 -->
    <div
      v-if="deleteTarget"
      class="modal-backdrop"
      role="dialog"
      aria-modal="true"
      aria-labelledby="delete-modal-title"
      @click.self="closeDeleteModal"
    >
      <div class="modal-card">
        <h3 id="delete-modal-title">Xác nhận xóa thể loại</h3>
        <p>
          Bạn có chắc chắn muốn xóa thể loại
          <strong>{{ deleteTarget.code }} – {{ deleteTarget.name }}</strong>?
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
.search-card {
  padding: 16px 20px;
}

.search-bar {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}

.search-input-wrap {
  position: relative;
  flex: 1;
  min-width: 220px;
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

.name-cell {
  font-weight: 500;
}

.muted-cell {
  color: var(--text-muted);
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
</style>
