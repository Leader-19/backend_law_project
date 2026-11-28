<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import DashboardWelcomeHeader from '@/components/dashboard/DashboardWelcomeHeader.vue';
import DashboardAttentionList from '@/components/dashboard/DashboardAttentionList.vue';
import DashboardStats from '@/components/dashboard/DashboardStats.vue';
import DashboardSubscriptionCard from '@/components/dashboard/DashboardSubscriptionCard.vue';
import DashboardRecentPanels from '@/components/dashboard/DashboardRecentPanels.vue';
import DashboardCategorySection from '@/components/dashboard/DashboardCategorySection.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import {
    FolderTree,
    Users,
    FileText,
    BookOpen,
    Activity,
    ClipboardList,
    Award,
    UserCheck,
    MessageSquare,
} from '@lucide/vue';
import { computed } from 'vue';

interface DashboardProps {
    stats?: {
        total_categories: number;
        total_users: number;
        total_documents: number;
        total_text_contents: number;
        total_activities: number;
        pending_approvals: number;
        total_quizzes: number;
        total_quiz_attempts: number;
        total_certificates: number;
        open_messages: number;
    };
    recent_activity?: Array<{
        id: number;
        action: string;
        description: string;
        causer_name: string;
        created_at: string;
        severity?: string;
    }>;
    recent_documents?: Array<{
        id: number;
        doc_name: string;
        category_title: string;
        user_name: string;
        created_at: string;
    }>;
    categories?: Array<{
        id: number;
        title: string;
        description: string | null;
        documents_count: number;
        permission?: string;
        parent_id?: number | null;
    }>;
    subscription?: {
        id: number;
        status: string;
        starts_at: string;
        ends_at: string;
        plan: {
            id: number;
            name: string;
            slug: string;
            price: number;
            currency: string;
            max_categories: number | null;
            max_documents: number | null;
            max_text_contents: number | null;
            max_storage_mb: number | null;
        } | null;
    };
    document_usage?: {
        used: number;
        limit: number | null;
        remaining: number | null;
        percentage: number;
        at_limit: boolean;
    } | null;
}

const props = withDefaults(defineProps<DashboardProps & { activity_search?: string }>(), {
    stats: () => ({
        total_categories: 0,
        total_users: 0,
        total_documents: 0,
        total_text_contents: 0,
        total_activities: 0,
        pending_approvals: 0,
        total_quizzes: 0,
        total_quiz_attempts: 0,
        total_certificates: 0,
        open_messages: 0,
    }),
    recent_activity: () => [],
    recent_documents: () => [],
    categories: () => [],
    subscription: null,
    document_usage: null,
    activity_search: '',
});

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
];

const page = usePage();
const user = computed(() => page.props.auth.user as any);

const isAdmin = computed(() => {
    return user.value?.roles?.some((role: any) => role.name === 'Admin' || role.name === 'admin') ?? false;
});

const hasData = computed(() => {
    return props.stats.total_categories > 0 || props.stats.total_documents > 0 || props.stats.total_activities > 0;
});

const subscriptionPlan = computed(() => props.subscription?.plan);
const isSubscriptionActive = computed(() => props.subscription?.status === 'active');

// Items that need action right now, surfaced once instead of hidden among stat tiles.
const attentionItems = computed(() => {
    const items: Array<{ key: string; label: string; count: number; href: string; cta: string; icon: any }> = [];
    if (isAdmin.value && props.stats.pending_approvals > 0) {
        items.push({
            key: 'approvals',
            label: 'User accounts waiting for approval',
            count: props.stats.pending_approvals,
            href: '/user-approvals?status=pending',
            cta: 'Review',
            icon: UserCheck,
        });
    }
    if (isAdmin.value && props.stats.open_messages > 0) {
        items.push({
            key: 'messages',
            label: 'Open contact messages',
            count: props.stats.open_messages,
            href: '/contact-messages?status=open',
            cta: 'Reply',
            icon: MessageSquare,
        });
    }
    return items;
});

// Neutral overview tiles. Admin-only ones are filtered out for non-admins.
const overviewStats = computed(() => {
    const tiles = [
        { key: 'categories', label: 'Categories', value: props.stats.total_categories, icon: FolderTree, adminOnly: false, note: 'Category tree' },
        { key: 'users', label: 'Users', value: props.stats.total_users, icon: Users, adminOnly: true, note: 'All roles assigned' },
        {
            key: 'documents',
            label: isAdmin.value ? 'Items' : 'My items',
            value: props.stats.total_documents,
            icon: FileText,
            adminOnly: false,
            note: 'Category uploads',
        },
        { key: 'text', label: 'Text contents', value: props.stats.total_text_contents, icon: BookOpen, adminOnly: false, note: 'Book text entries' },
        { key: 'quizzes', label: 'Quizzes', value: props.stats.total_quizzes, icon: ClipboardList, adminOnly: true, note: `${props.stats.total_quiz_attempts} attempts` },
        { key: 'certificates', label: 'Certificates', value: props.stats.total_certificates, icon: Award, adminOnly: true, note: 'Manage', href: '/certificate-management' },
        { key: 'logs', label: 'System logs', value: props.stats.total_activities, icon: Activity, adminOnly: false, note: 'Action audit' },
    ];
    return tiles.filter((t) => !t.adminOnly || isAdmin.value);
});
</script>

<template>

    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-8 p-4 sm:p-8 max-w-8xl mx-auto w-full">
            <DashboardWelcomeHeader :is-admin="isAdmin" :user-name="user?.name" />

            <DashboardAttentionList :items="attentionItems" />

            <DashboardStats :items="overviewStats" />

            <DashboardCategorySection :categories="categories" :is-admin="isAdmin" />

                        <DashboardSubscriptionCard v-if="!isAdmin" :plan="subscriptionPlan" :is-active="isSubscriptionActive" :document-usage="document_usage" />

            <DashboardRecentPanels :activities="recent_activity" :documents="recent_documents" :has-data="hasData" :initial-search="props.activity_search" />
        </div>
    </AppLayout>
</template>
