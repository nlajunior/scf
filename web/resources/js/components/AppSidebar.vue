<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChartPie, FileDown, LayoutGrid, Receipt, Tags } from '@lucide/vue';
import CategoriaController from '@/actions/App/Http/Controllers/CategoriaController';
import ExportacaoController from '@/actions/App/Http/Controllers/ExportacaoController';
import GastoController from '@/actions/App/Http/Controllers/GastoController';
import ResumoController from '@/actions/App/Http/Controllers/ResumoController';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Painel',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Gastos',
        href: GastoController.index(),
        icon: Receipt,
    },
    {
        title: 'Resumo',
        href: ResumoController.index(),
        icon: ChartPie,
    },
    {
        title: 'Categorias',
        href: CategoriaController.index(),
        icon: Tags,
    },
    {
        title: 'Exportações',
        href: ExportacaoController.index(),
        icon: FileDown,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
