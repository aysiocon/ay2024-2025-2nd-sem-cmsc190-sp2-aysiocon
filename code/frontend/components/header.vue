<script setup>
import { MenuBar } from '#components';


</script>

<template>
    <div class="flex justify-between bg-bg py-4">
        <div class="flex items-center mx-4">
            <!-- <Icon class="z-50 cursor-pointer right-2 top-2 bg-white" size="30" name="i-lucide-menu"></Icon> -->
            <header class="flex items-center gap-2 p-4 hover:scale-[101%] transition cursor-pointer">
                <p class="font-bold text-white text-center text-2xl">EyeSecure</p>
            </header>
        </div>
        <div class="flex items-center space-x-4">
            <MenuBar />
        </div>
    </div>
</template>
