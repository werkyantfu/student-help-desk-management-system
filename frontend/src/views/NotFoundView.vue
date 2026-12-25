<script setup>
import { ArrowLeft } from 'lucide-vue-next';
</script>

<template>
  <div style="min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;background:var(--canvas);padding:2rem">
    <div style="font-size:6.5rem;font-weight:800;color:var(--gray-300);line-height:1;letter-spacing:-0.04em">404</div>
    <h1 style="font-size:1.45rem;font-weight:700;color:var(--navy);margin-top:0.75rem">Page not found</h1>
    <p style="color:var(--gray-500);margin-top:0.4rem;font-size:0.9rem">The page you're looking for doesn't exist.</p>
    <router-link to="/" class="btn btn-primary" style="margin-top:1.5rem">
      <ArrowLeft :size="15" /> Go home
    </router-link>
  </div>
</template>
