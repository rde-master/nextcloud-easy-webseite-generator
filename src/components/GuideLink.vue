<template>
	<a :href="href" target="_blank" rel="noreferrer noopener">{{ text || href.replace('https://', '') }}</a>
</template>

<script setup>
defineProps({
	href: { type: String, required: true },
	text: { type: String, default: '' },
})
</script>

<style scoped>
a { text-decoration: underline; }
</style>
