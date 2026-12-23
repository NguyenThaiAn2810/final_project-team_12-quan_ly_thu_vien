<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import api from '@/services/api';

const mode = ref('book');
const page = ref(1);
const perPage = ref(10);
function isoDate(date) {
  return date.toISOString().slice(0, 10);
}
const today = new Date();
const defaultDates = {
  from_date: isoDate(new Date(today.getFullYear() - 1, today.getMonth(), today.getDate())),
  to_date: isoDate(today),
};
const filters = reactive({ q: '', ...defaultDates });
const applied = reactive({ q: '', ...defaultDates });
const items = ref([]);
const pagination = ref({ page: 1, per_page: 10, total: 0, total_pages: 1 });
const loading = ref(false);
const errorMessage = ref('');

const pageNumbers = computed(() => {
  const total = pagination.value.total_pages || 1;
  const current = pagination.value.page || 1;
  if (total <= 7) return Array.from({ length: total }, (_, index) => index + 1);
  const result = [1];
  const start = Math.max(2, current - 1);
  const end = Math.min(total - 1, current + 1);
  if (start > 2) result.push('…');
  for (let value = start; value <= end; value += 1) result.push(value);
  if (end < total - 1) result.push('…');
  result.push(total);
  return result;
});

function formatDate(value) {
  return value || '—';
}

async function fetchHistory() {
  loading.value = true;
  errorMessage.value = '';
  try {
    const response = await api.get('/app/controller/ledger_history.php', {
      mode: mode.value,
      q: applied.q,
      from_date: applied.from_date,
      to_date: applied.to_date,
      page: page.value,
      per_page: perPage.value,
    });
    items.value = response?.data?.items || [];
    pagination.value = response?.data?.pagination || pagination.value;
  } catch (error) {
    items.value = [];
    errorMessage.value = error.message || 'Không thể tải lịch sử mượn.';
  } finally {
    loading.value = false;
  }
}

function submitFilters() {
  if (filters.from_date && filters.to_date && filters.from_date > filters.to_date) {
    errorMessage.value = 'Ngày bắt đầu phải trước hoặc bằng ngày kết thúc.';
    return;
  }
  Object.assign(applied, filters);
  page.value = 1;
  fetchHistory();
}

function resetFilters() {
  Object.assign(filters, { q: '', ...defaultDates });
  Object.assign(applied, filters);
  page.value = 1;
  fetchHistory();
}

function changeMode() {
  page.value = 1;
  fetchHistory();
}

function changePerPage() {
  page.value = 1;
  fetchHistory();
}

function goToPage(target) {
  if (typeof target !== 'number' || target < 1 || target > pagination.value.total_pages || target === page.value) return;
  page.value = target;
  fetchHistory();
}

onMounted(fetchHistory);
</script>

<template>
  <div>
    <div class="page-head">
      <div>
        <div class="breadcrumb"><span>Trang chủ</span><span>/</span><span>Lịch sử mượn</span></div>
        <h1 class="page-title">Lịch sử mượn</h1>
        <p class="page-subtitle">Tổng hợp các phiếu mượn theo sách hoặc theo bạn đọc.</p>
      </div>
    </div>

    <div v-if="errorMessage" class="alert alert-error" role="alert">{{ errorMessage }}</div>

    <section class="card filter-card">
      <form class="filter-grid" @submit.prevent="submitFilters">
        <div class="field-group search-field">
          <label class="field-label" for="history-search">Tìm kiếm</label>
          <input id="history-search" v-model="filters.q" class="input" maxlength="100" placeholder="Tên sách, ISBN, mã hoặc tên bạn đọc" />
        </div>
        <div class="field-group">
          <label class="field-label" for="history-from">Từ ngày</label>
          <input id="history-from" v-model="filters.from_date" class="input" type="date" />
        </div>
        <div class="field-group">
          <label class="field-label" for="history-to">Đến ngày</label>
          <input id="history-to" v-model="filters.to_date" class="input" type="date" />
        </div>
        <div class="filter-actions">
          <button class="btn btn-primary" type="submit" :disabled="loading">{{ loading ? 'Đang tải…' : 'Tìm kiếm' }}</button>
          <button class="btn" type="button" :disabled="loading" @click="resetFilters">Đặt lại</button>
        </div>
      </form>
    </section>

    <section class="card">
      <div class="table-toolbar">
        <div class="result-summary">Số nhóm kết quả: <span class="badge badge-primary">{{ pagination.total }}</span></div>
        <div class="toolbar-controls">
          <label for="history-mode">Hiển thị</label>
          <select id="history-mode" v-model="mode" class="select" :disabled="loading" @change="changeMode">
            <option value="book">Theo sách</option>
            <option value="user">Theo bạn đọc</option>
          </select>
          <label for="history-per-page">Số dòng</label>
          <select id="history-per-page" v-model.number="perPage" class="select" :disabled="loading" @change="changePerPage">
            <option :value="10">10</option>
            <option :value="20">20</option>
          </select>
        </div>
      </div>

      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr v-if="mode === 'book'">
              <th>Sách</th><th>Thể loại</th><th>Lượt mượn</th><th>Đang mượn</th><th>Trả muộn</th><th>Lần gần nhất</th>
            </tr>
            <tr v-else>
              <th>Bạn đọc</th><th>Loại</th><th>Lượt mượn</th><th>Đang mượn</th><th>Trả muộn</th><th>Lần gần nhất</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading && items.length === 0"><td colspan="6" class="empty-cell">Đang tải lịch sử mượn…</td></tr>
            <tr v-else-if="items.length === 0"><td colspan="6" class="empty-cell">Không có lịch sử phù hợp.</td></tr>
            <template v-else-if="mode === 'book'">
              <tr v-for="item in items" :key="`book-${item.book_id}`">
                <td><strong>{{ item.book_name }}</strong><small v-if="item.isbn" class="subline">ISBN: {{ item.isbn }}</small></td>
                <td>{{ item.category_name }}</td><td>{{ item.loan_count }}</td><td>{{ item.active_count }}</td><td>{{ item.late_return_count }}</td><td>{{ formatDate(item.last_borrowed_date) }}</td>
              </tr>
            </template>
            <template v-else>
              <tr v-for="item in items" :key="`user-${item.user_id}`">
                <td><strong>{{ item.user_code || '—' }} · {{ item.user_name }}</strong></td>
                <td>{{ item.user_type === 1 ? 'Giáo viên' : 'Sinh viên' }}</td><td>{{ item.loan_count }}</td><td>{{ item.active_count }}</td><td>{{ item.late_return_count }}</td><td>{{ formatDate(item.last_borrowed_date) }}</td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>

      <div v-if="pagination.total_pages > 1" class="pager">
        <span class="pager-info">Trang {{ pagination.page }} / {{ pagination.total_pages }} · Tổng {{ pagination.total }}</span>
        <div class="pager-buttons">
          <button class="btn btn-sm" type="button" :disabled="loading || pagination.page <= 1" @click="goToPage(pagination.page - 1)">Trước</button>
          <template v-for="(entry, index) in pageNumbers" :key="`${entry}-${index}`">
            <span v-if="entry === '…'" class="pager-ellipsis">…</span>
            <button v-else class="btn btn-sm" type="button" :class="{ active: entry === pagination.page }" :disabled="loading" @click="goToPage(entry)">{{ entry }}</button>
          </template>
          <button class="btn btn-sm" type="button" :disabled="loading || pagination.page >= pagination.total_pages" @click="goToPage(pagination.page + 1)">Sau</button>
        </div>
      </div>
    </section>
  </div>
</template>

<style scoped>
.filter-card { padding: 18px 20px; }
.filter-grid { display: grid; grid-template-columns: minmax(220px, 2fr) repeat(2, minmax(140px, 1fr)) auto; align-items: end; gap: 12px; }
.field-group { margin: 0; }
.filter-actions { display: flex; gap: 8px; }
.table-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 14px; }
.toolbar-controls { display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--text-muted); }
.toolbar-controls .select { width: auto; }
.result-summary { font-size: 14px; font-weight: 600; }
.empty-cell { padding: 34px 16px; text-align: center; color: var(--text-muted); }
.subline { display: block; margin-top: 3px; color: var(--text-muted); font-size: 12px; }
@media (max-width: 800px) { .filter-grid { grid-template-columns: 1fr 1fr; } .search-field, .filter-actions { grid-column: 1 / -1; } }
@media (max-width: 540px) { .filter-grid { grid-template-columns: 1fr; } .search-field, .filter-actions { grid-column: auto; } .filter-actions { justify-content: stretch; } .filter-actions .btn { flex: 1; } .toolbar-controls { width: 100%; flex-wrap: wrap; } }
</style>
