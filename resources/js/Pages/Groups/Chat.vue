<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="back" @click="router.visit(`/groups/${groupId}`)">← Group</div>
        <div class="title">{{ groupName }} — <em>Chat</em></div>
      </div>

      <div class="messages">
        <div v-if="messages.length === 0" class="empty">No messages yet.</div>
        <div v-for="m in messages" :key="m.id" :class="['msg', `role-${m.sender_role}`]">
          <div class="msg-label">{{ m.sender_label }}</div>
          <div class="msg-body">{{ m.body }}</div>
        </div>
      </div>

      <form class="composer" @submit.prevent="send">
        <textarea v-model="body" placeholder="Type a message..." rows="2"></textarea>
        <button type="submit" :disabled="!body.trim() || sending">Send</button>
      </form>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  groupId: String,
  groupName: String,
  messages: Array,
})

const body = ref('')
const sending = ref(false)

function send() {
  if (!body.value.trim()) return
  sending.value = true
  router.post(`/groups/${props.groupId}/chat`, { body: body.value }, {
    onFinish: () => { sending.value = false; body.value = '' },
  })
}
</script>

<style scoped>
.screen { min-height: calc(100vh - 60px); padding: 16px 20px 80px; display: flex; flex-direction: column; }
.hdr { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; }
.back { font-size: 12px; color: #aaa; cursor: pointer; }
.back:hover { color: #00f5d4; }
.title { font-size: 18px; font-weight: 900; color: #fff; }
.title em { font-style: normal; color: #00f5d4; }
.messages { flex: 1; display: flex; flex-direction: column; gap: 10px; margin-bottom: 16px; }
.empty { color: #555; font-size: 12px; text-align: center; padding: 40px 0; }
.msg { background: #111; border: 1px solid #1e1e1e; border-radius: 10px; padding: 10px 14px; max-width: 80%; }
.msg.role-admin { border-color: rgba(0,245,212,.3); align-self: flex-start; }
.msg.role-seller { border-color: rgba(255,180,0,.3); align-self: flex-start; }
.msg.role-owner { align-self: flex-end; }
.msg-label { font-size: 9px; font-weight: 700; letter-spacing: .08em; color: #555; margin-bottom: 4px; }
.role-admin .msg-label { color: #00f5d4; }
.role-seller .msg-label { color: #ffb400; }
.msg-body { font-size: 13px; color: #ddd; line-height: 1.5; white-space: pre-line; }
.composer { display: flex; gap: 8px; }
.composer textarea { flex: 1; background: #0a0a0a; border: 1px solid #1e1e1e; border-radius: 10px; padding: 10px 12px; color: #fff; font-size: 13px; resize: none; }
.composer button { background: #00f5d4; border: none; color: #0a0a0a; border-radius: 10px; padding: 0 18px; font-weight: 900; font-size: 13px; cursor: pointer; }
.composer button:disabled { opacity: .4; cursor: not-allowed; }
</style>
