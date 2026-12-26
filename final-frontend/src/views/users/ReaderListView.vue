<script setup>
import { nextTick, onMounted, reactive, ref, watch } from 'vue';
import { RouterLink } from 'vue-router';
import api from '@/services/api';
const filters=reactive({type:'',status:'',q:'',reset_requested:false,per_page:10});
const items=ref([]), page=ref(1), pagination=ref({total:0,total_pages:1}), busy=ref(false), error=ref(''), message=ref(''), selected=ref(null);
const labels={lock:'Khóa tài khoản',unlock:'Mở khóa tài khoản',delete:'Xóa bạn đọc',reset_password:'Cấp lại mật khẩu và gửi email'};
let dialog=null,opener=null;
watch(selected,async(value)=>{
  if(value) {opener=document.activeElement;await nextTick();dialog=document.querySelector('[role=dialog]');dialog?.querySelector('button')?.focus();}
  else if(opener?.isConnected) opener.focus();
});
function dialogKey(event) {
  if(event.key==='Escape'&&!busy.value) {selected.value=null;event.preventDefault();}
  if(event.key==='Tab'&&dialog) {
    const buttons=[...dialog.querySelectorAll('button:not(:disabled)')];
    if(!buttons.length)return;
    const first=buttons[0],last=buttons[buttons.length-1];
    if(event.shiftKey&&document.activeElement===first) {last.focus();event.preventDefault();}
    else if(!event.shiftKey&&document.activeElement===last) {first.focus();event.preventDefault();}
  }
}
let sequence=0;
async function load() {
  const current=++sequence;
  busy.value=true; error.value='';
  try {
    const response=await api.get('/app/controller/readers.php',{...filters,reset_requested:filters.reset_requested?'1':'',page:page.value});
    if(current===sequence) { items.value=response.data.items; pagination.value=response.data.pagination; }
  } catch(err) { if(current===sequence) { error.value=err.message; items.value=[]; pagination.value={total:0,total_pages:1}; } }
  finally { if(current===sequence) busy.value=false; }
}
function search() { message.value=''; page.value=1; load(); }
function move(delta) { page.value+=delta; load(); }
async function perform() {
  if(busy.value || !selected.value) return;
  busy.value=true; error.value=''; message.value='';
  const {action,user}=selected.value;
  try {
    const response=action==='delete'?await api.delete('/app/controller/readers.php',{id:user.id})
      :await api.post(`/app/controller/readers.php?action=${action}`,{id:user.id});
    message.value=response.message; selected.value=null;
    // Xóa dòng cuối trang: quay về trang đầu để luôn hiển thị danh sách hợp lệ.
    if(action==='delete' && items.value.length===1) page.value=1;
    await load();
  } catch(err) {
    selected.value=null;
    if ([404,409].includes(err.status)) await load();
    if (!error.value) error.value=err.message;
  }
  finally { busy.value=false; }
}
onMounted(load);
</script>
<template>
  <section class="card">
    <div class="page-head"><div><h1 class="page-title">Quản lý bạn đọc</h1><p class="page-subtitle">Tìm kiếm, quản lý trạng thái và xử lý yêu cầu cấp lại mật khẩu.</p></div><RouterLink class="btn btn-primary" to="/admin/users/new">Thêm bạn đọc</RouterLink></div>
    <p v-if="error" class="alert alert-error" role="alert">{{ error }}</p><p v-if="message" class="alert alert-success" role="status">{{ message }}</p>
    <form class="reader-filters" @submit.prevent="search"><div><label for="reader-type">Phân loại</label><select id="reader-type" v-model="filters.type" class="select"><option value="">Tất cả</option><option value="1">Giáo viên</option><option value="2">Sinh viên</option></select></div><div><label for="reader-status">Trạng thái</label><select id="reader-status" v-model="filters.status" class="select"><option value="">Tất cả</option><option value="0">Chưa kích hoạt</option><option value="1">Hoạt động</option><option value="2">Bị khóa</option></select></div><div><label for="reader-query">Từ khóa</label><input id="reader-query" v-model="filters.q" class="input" placeholder="Mã, tên, email, mô tả" maxlength="100" /></div><label><input v-model="filters.reset_requested" type="checkbox" /> Yêu cầu reset</label><button class="btn btn-primary" :disabled="busy">Tìm kiếm</button></form>
    <p v-if="busy || !error || items.length" role="status">{{ busy?'Đang tải…':`Số người dùng tìm thấy: ${pagination.total}` }}</p>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>Mã</th><th>Họ tên / Email</th><th>Phân loại</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody><tr v-for="user in items" :key="user.id"><td>{{ user.user_code||'(chưa cấp)' }}</td><td>{{ user.name }}<br /><span class="field-hint">{{ user.email }}</span></td><td>{{ Number(user.type)===1?'Giáo viên':'Sinh viên' }}</td><td>{{ ['Chưa kích hoạt','Hoạt động','Bị khóa'][user.status] }}</td><td><div class="row-actions"><button v-if="Number(user.status)!==0" class="btn btn-sm" :disabled="busy" @click="selected={action:Number(user.status)===1?'lock':'unlock',user}">{{ Number(user.status)===1?'Khóa':'Mở khóa' }}</button><button v-if="Number(user.reset_requested)===1 && Number(user.status)===1" class="btn btn-sm" :disabled="busy" @click="selected={action:'reset_password',user}">Reset mật khẩu</button><button class="btn btn-danger-outline btn-sm" :disabled="busy" @click="selected={action:'delete',user}">Xóa</button><span class="field-hint" title="Chức năng sửa bạn đọc thuộc thành viên B, chưa có route">Sửa · Chờ tích hợp</span></div></td></tr><tr v-if="!busy && !error && !items.length"><td colspan="5" class="text-center">Không có bạn đọc phù hợp.</td></tr></tbody></table></div>
    <div v-if="!error || items.length" class="pager"><label>Số dòng <select :disabled="busy" v-model="filters.per_page" class="select" style="width:80px" @change="search"><option :value="10">10</option><option :value="20">20</option></select></label><div class="pager-buttons"><button class="btn" :disabled="busy || page<=1" @click="move(-1)">Trước</button><span>Trang {{ page }} / {{ pagination.total_pages }}</span><button class="btn" :disabled="busy || page>=pagination.total_pages" @click="move(1)">Sau</button></div></div>
    <div v-if="selected" class="modal-backdrop" @keydown="dialogKey"><section class="modal-card" role="dialog" aria-modal="true" aria-labelledby="reader-confirm-title"><h2 id="reader-confirm-title">{{ labels[selected.action] }}?</h2><p>{{ selected.user.email }}</p><p v-if="selected.action==='reset_password'">Mật khẩu mới chỉ được gửi qua email cho bạn đọc. Không hiển thị tại đây.</p><div class="modal-actions"><button class="btn" :disabled="busy" @click="selected=null">Hủy</button><button class="btn btn-primary" :disabled="busy" @click="perform">{{ busy?'Đang xử lý…':'Xác nhận' }}</button></div></section></div>
  </section>
</template>
<style scoped>
.reader-filters{display:flex;gap:12px;align-items:end;flex-wrap:wrap}.reader-filters>div{min-width:150px;flex:1}.reader-filters label{display:block;font-size:13px;color:var(--text-secondary);margin-bottom:4px}.row-actions{display:flex;gap:6px;flex-wrap:wrap;align-items:center}.modal-card{overflow-wrap:anywhere}.modal-card h2{font-size:18px}
</style>
