<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter, RouterLink } from 'vue-router';
import api from '@/services/api';

const route = useRoute();
const router = useRouter();
const form = reactive({ code: '', name: '', sort_order: '' });
const errors = ref({});
const message = ref('');
const loading = ref(true);
const saving = ref(false);

async function load() {
  try {
    const response = await api.get('/app/controller/categories.php', { id: route.params.id });
    Object.assign(form, response.data);
    form.sort_order = String(form.sort_order);
  } catch (error) {
    message.value = error.message || 'Không thể tải thể loại.';
  } finally { loading.value = false; }
}
async function save() {
  errors.value = {}; message.value = ''; saving.value = true;
  try {
    await api.post(`/app/controller/categories.php?action=update&id=${route.params.id}`, form);
    await router.replace('/admin/categories');
  } catch (error) {
    errors.value = error.errors || {};
    message.value = Object.keys(errors.value).length ? '' : (error.message || 'Không thể cập nhật thể loại.');
  } finally { saving.value = false; }
}
onMounted(load);
</script>
<template>
  <section class="card edit-card">
    <div class="breadcrumb"><RouterLink to="/admin">Trang chủ</RouterLink><span>/</span><RouterLink to="/admin/categories">Thể loại</RouterLink><span>/ Sửa</span></div>
    <h1 class="page-title">Sửa thể loại</h1>
    <p v-if="message" class="alert alert-error">{{ message }}</p>
    <p v-if="loading" class="alert alert-info">Đang tải…</p>
    <form v-else @submit.prevent="save">
      <div class="field-group"><label class="field-label" for="edit-code">Mã thể loại</label><input id="edit-code" v-model="form.code" class="input" :class="{ 'has-error': errors.code }" maxlength="10" /><span v-if="errors.code" class="field-error">{{ errors.code }}</span></div>
      <div class="field-group"><label class="field-label" for="edit-name">Tên thể loại</label><input id="edit-name" v-model="form.name" class="input" :class="{ 'has-error': errors.name }" maxlength="50" /><span v-if="errors.name" class="field-error">{{ errors.name }}</span></div>
      <div class="field-group"><label class="field-label" for="edit-sort">Thứ tự</label><input id="edit-sort" v-model="form.sort_order" class="input" inputmode="numeric" /><span v-if="errors.sort_order" class="field-error">{{ errors.sort_order }}</span></div>
      <div class="form-actions"><RouterLink class="btn" to="/admin/categories">Hủy</RouterLink><button class="btn btn-primary" :disabled="saving">{{ saving ? 'Đang lưu…' : 'Lưu thay đổi' }}</button></div>
    </form>
  </section>
</template>
<style scoped>.edit-card{max-width:680px;margin:0 auto}.form-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:20px}</style>
