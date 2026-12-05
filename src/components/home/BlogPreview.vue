<template>
  <section class="section" aria-label="اخبار و وبلاگ">
    <div class="container">
      <div class="section-head">
        <h2>اخبار و <span class="grad">وبلاگ</span></h2>
        <a class="more-link" :href="link('/blog')">مشاهده همه مطالب</a>
      </div>
      <div class="blog-grid">
        <article v-for="post in BLOG_POSTS.slice(0, 3)" :key="post.id" class="blog-card">
          <div class="blog-meta">
            <span class="blog-category">{{ post.category }}</span>
            <span class="blog-date">{{ faDigits(post.date) }}</span>
          </div>
          <h3 class="blog-title">
            <a :href="link(`/blog/${post.slug}`)">{{ post.title }}</a>
          </h3>
          <p class="blog-excerpt">{{ post.excerpt }}</p>
          <a class="blog-link" :href="link(`/blog/${post.slug}`)">ادامه مطلب</a>
        </article>
      </div>
    </div>
  </section>
</template>

<script setup>
import { BLOG_POSTS, faDigits } from '../../data/store.js'
import { link } from '../../router.js'
</script>

<style scoped>
.more-link {
  font-size: 13px;
  font-weight: 700;
  color: var(--accent-a);
}
.blog-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 18px;
}
.blog-card {
  border-radius: var(--radius);
  border: 1px solid var(--border);
  background: var(--surface);
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  box-shadow: var(--shadow);
}
.blog-meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}
.blog-category {
  font-size: 11px;
  font-weight: 700;
  padding: 4px 10px;
  border-radius: 999px;
  background: var(--accent-grad);
  color: #fff;
}
.blog-date {
  font-size: 12px;
  color: var(--muted);
}
.blog-title {
  margin: 0;
  font-size: 16px;
  font-weight: 800;
  line-height: 1.8;
}
.blog-title a {
  color: var(--text);
}
.blog-excerpt {
  margin: 0;
  font-size: 13px;
  color: var(--muted);
  line-height: 1.8;
  flex: 1;
}
.blog-link {
  font-size: 13px;
  font-weight: 700;
  color: var(--accent-a);
}
@media (max-width: 1024px) {
  .blog-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}
@media (max-width: 560px) {
  .blog-grid {
    grid-template-columns: 1fr;
  }
}
</style>
