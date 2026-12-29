<script setup>
import { nextTick, onBeforeUnmount, reactive, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { avatarError, readerAdminErrors } from '@/services/readerValidation';
import ReaderFields from '@/components/ReaderFields.vue';
import api from '@/services/api';
const form=reactive({name:'',type:'',user_code:'',email:'',password:'',description:''});
const avatar=ref(null),preview=ref(''),step=ref(1),busy=ref(false),errors=ref({}),message=ref(''),formElement=ref(null);
function choose(file) { if(preview.value) URL.revokeObjectURL(preview.value); avatar.value=file; preview.value=file?URL.createObjectURL(file):''; }
onBeforeUnmount(()=>{ if(preview.value) URL.revokeObjectURL(preview.value); form.password=''; });
async function submit() {
  if (busy.value || step.value === 3) return;
  message.value = '';
  const issues = readerAdminErrors(form);
  const fileError = avatar.value ? avatarError(avatar.value) : 'Hãy chọn avatar.';
  if (fileError) issues.avatar = fileError;
  errors.value = issues;
  if (Object.keys(issues).length) {
    step.value = 1;
    await nextTick();
    formElement.value?.querySelector('[aria-invalid=true]')?.focus();
    return;
  }
  busy.value = true;
  const data=new FormData(); Object.entries(form).forEach(([key,value])=>data.append(key,value)); if(avatar.value) data.append('avatar',avatar.value);
  try {
    const response=await api.post(`/app/controller/readers.php?action=${step.value===1?'validate':'create'}`,data);
    if(step.value===1) {
      for (const key of ['name', 'email', 'user_code', 'description']) form[key] = form[key].trim();
      step.value=2;
    }
    else { step.value=3; message.value=response.message; form.password=''; }
  } catch(err) { errors.value=err.errors||{}; message.value=err.message; if(err.status===422) {step.value=1; await nextTick(); formElement.value?.querySelector('[aria-invalid=true]')?.focus();} }
  finally {busy.value=false;}
}
</script>
<template>
  <section class="card" style="max-width:740px;margin:0 auto"><div class="page-head"><div><h1 class="page-title">Thêm bạn đọc</h1><p class="page-subtitle">{{ ['Nhập thông tin','Xác nhận thông tin','Hoàn tất'][step-1] }} · Bước {{ step }}/3</p></div><RouterLink to="/admin/users">Danh sách bạn đọc</RouterLink></div>
    <p v-if="message" :class="['alert',step===3?'alert-success':'alert-error']" role="status">{{ message }}</p>
    <form v-if="step<3" ref="formElement" novalidate @submit.prevent="submit">
      <fieldset :disabled="busy" style="border:0;padding:0;margin:0;min-width:0">
        <div v-show="step===1"><ReaderFields :form="form" :errors="errors" @avatar="choose" /></div>
        <dl v-if="step===2" class="reader-summary">
          <dt>Họ và tên</dt><dd>{{ form.name }}</dd>
          <dt>Phân loại</dt><dd>{{ Number(form.type)===1 ? 'Giáo viên' : 'Sinh viên' }}</dd>
          <dt>Mã người dùng</dt><dd>{{ form.user_code }}</dd>
          <dt>Email</dt><dd>{{ form.email }}</dd>
          <dt>Mật khẩu ban đầu</dt><dd>••••••••</dd>
          <dt>Mô tả chi tiết</dt><dd>{{ form.description }}</dd>
          <dt>Ảnh đại diện</dt><dd>{{ avatar.name }}</dd>
        </dl>
        <img v-if="preview" :src="preview" alt="Ảnh đại diện đã chọn" style="width:72px;height:72px;object-fit:cover;border-radius:50%;margin-bottom:16px" />
        <p v-if="step===2" class="alert alert-info">Tài khoản được kích hoạt ngay. Thủ thư thông báo mật khẩu ban đầu trực tiếp cho bạn đọc.</p>
        <div style="display:flex;gap:12px;flex-wrap:wrap">
          <button v-if="step===2" class="btn" type="button" @click="step=1">Sửa lại</button>
          <button class="btn btn-primary">{{ busy ? 'Đang xử lý...' : step===1 ? 'Xác nhận' : 'Đăng ký bạn đọc' }}</button>
        </div>
      </fieldset>
    </form>
    <RouterLink v-else class="btn btn-primary" to="/admin">Trở về trang chủ</RouterLink>
  </section>
</template>
<style scoped>.reader-summary dt{color:var(--text-muted);font-size:12px}.reader-summary dd{margin:4px 0 18px;white-space:pre-wrap;overflow-wrap:anywhere}</style>
