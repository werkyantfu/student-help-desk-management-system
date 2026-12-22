<template>
  <div style="min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;background:var(--gray-50);padding:2rem">
    <div style="font-size:7rem;font-weight:900;color:var(--gray-200);line-height:1">404</div>
    <h1 style="font-size:1.5rem;font-weight:700;color:var(--gray-700);margin-top:1rem">Page not found</h1>
    <p style="color:var(--gray-400);margin-top:0.5rem">The page you're looking for doesn't exist.</p>
    <router-link to="/" class="btn btn-primary" style="margin-top:1.5rem">← Go home</router-link>
  </div>
</template>
