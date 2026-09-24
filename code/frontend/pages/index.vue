<script setup lang="ts">
definePageMeta({
  layout: false, 
   middleware: () => {
    return navigateTo('/login')
  }
});
</script>
