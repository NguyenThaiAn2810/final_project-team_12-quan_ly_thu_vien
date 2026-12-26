<script setup>
import { onMounted, onBeforeUnmount, reactive, ref } from 'vue';
import api from '@/services/api';
import { passwordError } from '@/services/readerValidation';
import { setAccount } from '@/stores/auth';
const profile=ref(null),name=ref(''),avatar=ref(null),preview=ref(''),busy=ref(false),error=ref(''),message=ref(''),errors=ref({});
const avatarInput = ref(null);
const passwords=reactive({current_password:'',password:'',password_confirmation:''});
function choose(event) { if(preview.value) URL.revokeObjectURL(preview.value); avatar.value=event.target.files?.[0]||null; preview.value=avatar.value?URL.createObjectURL(avatar.value):''; }
onBeforeUnmount(()=>{if(preview.value) URL.revokeObjectURL(preview.value); Object.keys(passwords).forEach(key=>passwords[key]='');});
async function load() {
  busy.value=true; error.value='';
  try { const response=await api.get('/app/controller/profile.php'); profile.value=response.data; name.value=profile.value.name; }
  catch(err) {error.value=err.message;} finally {busy.value=false;}
}
async function save(action) {
  if(busy.value) return; busy.value=true; error.value=''; message.value=''; errors.value={};
  try {
    let data;
    if(action==='change_password') {
      const problem = passwordError(passwords.password);
      if (problem) errors.value.password = problem;
      if (!passwords.current_password) errors.value.current_password = 'Hãy nhập mật khẩu hiện tại.';
      else if (passwords.password === passwords.current_password) errors.value.password = 'Mật khẩu mới phải khác mật khẩu hiện tại.';
      if (passwords.password_confirmation !== passwords.password) errors.value.password_confirmation = 'Mật khẩu nhập lại không khớp.';
      if (Object.keys(errors.value).length) return;
      data={...passwords};
    }
    else {data=new FormData(); data.append('name',name.value); if(avatar.value) data.append('avatar',avatar.value);}
    const response=await api.post('/app/controller/profile.php'+(action?'?action='+action:''),data);
    message.value=response.message;
    if(action==='change_password') Object.keys(passwords).forEach(key=>passwords[key]='');
    else {
      setAccount(response.data);
      profile.value = { ...profile.value, ...response.data };
      name.value = response.data.name;
      avatar.value = null;
      if (avatarInput.value) avatarInput.value.value = '';
      if (preview.value) URL.revokeObjectURL(preview.value);
      preview.value = '';
    }
  } catch(err) {errors.value=err.errors||{};error.value=err.message;}
  finally {busy.value=false;}
}
onMounted(load);
</script>
<template>
  <section class="card" style="max-width:740px;margin:0 auto"><h1 class="page-title">Hồ sơ cá nhân</h1><p v-if="error" class="alert alert-error" role="alert">{{ error }}</p><p v-if="message" class="alert alert-success" role="status">{{ message }}</p><p v-if="busy" role="status">Đang xử lý…</p>
    <template v-if="profile"><dl class="profile-details"><dt>Email</dt><dd>{{ profile.email }}</dd><dt>Mã bạn đọc</dt><dd>{{ profile.user_code||'(chưa cấp)' }}</dd><dt>Phân loại</dt><dd>{{ Number(profile.type)===1?'Giáo viên':'Sinh viên' }}</dd></dl>
      <form novalidate @submit.prevent="save('')"><fieldset :disabled="busy" style="border:0;padding:0;margin:0;min-width:0"><div class="field-group"><label for="profile-name" class="field-label">Họ và tên</label><input id="profile-name" v-model="name" class="input" maxlength="100" autocomplete="name" :aria-invalid="!!errors.name" /><span class="field-error">{{ errors.name }}</span></div><div class="field-group"><label for="profile-avatar" class="field-label">Ảnh đại diện</label><img v-if="preview||profile.avatar" :src="preview||'/web/avatar/'+encodeURIComponent(profile.avatar)" alt="Ảnh đại diện" style="width:72px;height:72px;object-fit:cover;border-radius:50%" /><input ref="avatarInput" id="profile-avatar" type="file" style="max-width:100%" accept=".jpg,.jpeg,.png,.gif" @change="choose" /><span class="field-hint">Bỏ trống để giữ ảnh hiện tại. Tối đa 2MB.</span><span class="field-error">{{ errors.avatar }}</span></div><button class="btn btn-primary">Cập nhật hồ sơ</button></fieldset></form>
      <h2 class="card-title" style="margin-top:36px">Đổi mật khẩu</h2><p class="field-hint">Mật khẩu mới 8–32 ký tự, có cả chữ và số.</p><form novalidate @submit.prevent="save('change_password')"><fieldset :disabled="busy" style="border:0;padding:0;margin:0;min-width:0"><div v-for="[key,label] in [['current_password','Mật khẩu hiện tại'],['password','Mật khẩu mới'],['password_confirmation','Nhập lại mật khẩu mới']]" :key="key" class="field-group"><label class="field-label" :for="'profile-'+key">{{ label }}</label><input :id="'profile-'+key" v-model="passwords[key]" class="input" type="password" :autocomplete="key==='current_password'?'current-password':'new-password'" :aria-invalid="!!errors[key]" /><span class="field-error">{{ errors[key] }}</span></div><button class="btn btn-primary">Đổi mật khẩu</button></fieldset></form>
    </template><button v-else-if="!busy" class="btn" @click="load">Thử lại</button>
  </section>
</template>
<style scoped>.profile-details{display:grid;grid-template-columns:120px 1fr;gap:12px;margin:24px 0}.profile-details dt{color:var(--text-muted)}.profile-details dd{margin:0;overflow-wrap:anywhere}@media(max-width:450px){.profile-details{grid-template-columns:1fr;gap:6px}}</style>
