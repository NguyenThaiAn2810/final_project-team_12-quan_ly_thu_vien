<script setup>
// Form No9 (A). B có thể dùng cùng trường name/type/user_code/email/password/description/avatar cho No10.
defineProps({ form:{type:Object,required:true},errors:{type:Object,default:()=>({})} });
defineEmits(['avatar']);
const fields=[['name','Họ và tên','text',100],['user_code','Mã SV / GV','text',10],['email','Email','email',100],['password','Mật khẩu ban đầu','password',32]];
</script>
<template>
  <div v-for="[key,label,type,max] in fields" :key="key" class="field-group"><label class="field-label" :for="'reader-'+key">{{ label }} *</label><input :id="'reader-'+key" v-model="form[key]" class="input" :type="type" :maxlength="max" :autocomplete="key==='password'?'new-password':'off'" :aria-invalid="!!errors[key]" :aria-describedby="'reader-error-'+key" /><span :id="'reader-error-'+key" class="field-error">{{ errors[key] }}</span><span v-if="key==='password'" class="field-hint">8–32 ký tự, có chữ hoa, chữ thường, số và ký tự đặc biệt.</span></div>
  <div class="field-group"><label for="reader-form-type" class="field-label">Phân loại *</label><select id="reader-form-type" v-model="form.type" class="select" :aria-invalid="!!errors.type"><option value="">Chọn phân loại</option><option value="1">Giáo viên</option><option value="2">Sinh viên</option></select><span class="field-error">{{ errors.type }}</span></div>
  <div class="field-group"><label for="reader-description" class="field-label">Mô tả chi tiết *</label><textarea id="reader-description" v-model="form.description" class="input" style="height:100px;padding:10px" maxlength="1000" :aria-invalid="!!errors.description"></textarea><span class="field-error">{{ errors.description }}</span></div>
  <div class="field-group"><label for="reader-avatar" class="field-label">Ảnh đại diện *</label><input id="reader-avatar" type="file" accept=".jpg,.jpeg,.png,.gif" :aria-invalid="!!errors.avatar" @change="$emit('avatar',$event.target.files?.[0]||null)" /><span class="field-hint">JPG, PNG hoặc GIF, tối đa 2MB.</span><span class="field-error">{{ errors.avatar }}</span></div>
</template>
