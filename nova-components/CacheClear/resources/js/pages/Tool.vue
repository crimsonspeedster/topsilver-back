<template>
    <div>
        <Head title="Очистка кэша" />
        <Heading class="mb-6">Очистка кэша проекта</Heading>
        <Card class="p-6">
            <button
                class="btn btn-default btn-primary"
                :disabled="loading"
                @click="clearCache"
            >
                {{ loading ? 'Очищаем…' : 'Очистить кэш' }}
            </button>
        </Card>
    </div>
</template>

<script>
export default {
    data: () => ({ loading: false }),
    methods: {
        async clearCache() {
            this.loading = true
            try {
                const { data } = await Nova.request().post('/nova-vendor/cache-clear/clear')
                Nova.success(data.message)
            } catch (error) {
                Nova.error(error.response?.status === 403 ? 'Недостаточно прав.' : 'Не удалось очистить кэш.')
            } finally {
                this.loading = false
            }
        },
    },
}
</script>
