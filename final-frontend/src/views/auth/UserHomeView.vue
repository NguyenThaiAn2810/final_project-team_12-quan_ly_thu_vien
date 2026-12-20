<template>
  <section class="card">
    <h1 class="page-title" style="margin-bottom: 8px">Trang chủ Bạn đọc</h1>
    <p class="page-subtitle">
      Chào mừng bạn đến thư viện. Việc mượn và trả sách được thực hiện tại quầy thủ thư.
    </p>
    <div class="reader-menu">
      <article v-for="item in ['Tra cứu sách', 'Sách của tôi', 'Hồ sơ cá nhân']" :key="item" aria-disabled="true">
        <h2>{{ item }}</h2><p>Chức năng sẽ có ở mốc T5.</p>
      </article>
    </div>
  </section>
</template>
<style scoped>
.reader-menu{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:16px;margin-top:24px}
article{border:1px solid var(--border);border-radius:var(--radius-md);padding:20px;background:var(--surface-muted)}
h2{font-size:16px;margin:0 0 8px}article p{color:var(--text-muted);margin:0}
</style>
