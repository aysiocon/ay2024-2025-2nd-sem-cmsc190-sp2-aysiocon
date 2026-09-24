<script setup lang="ts">
import Header from '~/components/header.vue';

</script>

<template>
    <div class="flex flex-col h-screen w-screen overflow-hidden ">
        <Header />
        <div class="flex-1 overflow-hidden bg-bg flex flex-col items-start pb-8 px-8 h-full w-full">
            <slot />
        </div>
    </div>
</template>
