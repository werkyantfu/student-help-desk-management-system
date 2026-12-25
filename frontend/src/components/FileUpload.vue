<script setup>
import { ref } from 'vue';
import { Paperclip } from 'lucide-vue-next';
import { supportRequestsApi } from '../services/supportRequests.service.js';
const props = defineProps({ requestCode: String });
const emit  = defineEmits(['uploaded']);
const busy  = ref(false);
const err   = ref('');
async function handle(e) {
  const file = e.target.files[0];
  if (!file) return;
  busy.value = true; err.value = '';
  try { await supportRequestsApi.uploadAttachment(props.requestCode, file); emit('uploaded'); e.target.value = ''; }
  catch { err.value = 'Upload failed. Max 5 MB, JPEG/PNG/PDF only.'; }
  finally { busy.value = false; }
}
</script>
<template>
  <div>
    <label class="label" style="margin-bottom:0.4rem;display:flex;align-items:center;gap:0.4rem"><Paperclip :size="14" /> Attach file <span style="font-weight:400;color:var(--gray-400)">(JPEG · PNG · PDF · max 5 MB)</span></label>
    <input type="file" accept=".jpg,.jpeg,.png,.pdf" @change="handle" :disabled="busy" class="input" />
    <p v-if="busy" style="font-size:0.8rem;color:var(--primary);margin-top:0.3rem">Uploading…</p>
    <p v-if="err"  style="font-size:0.8rem;color:var(--danger);margin-top:0.3rem">{{ err }}</p>
  </div>
</template>
