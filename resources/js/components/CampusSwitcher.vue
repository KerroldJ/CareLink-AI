<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Building2, Check, ChevronsUpDown, Globe } from '@lucide/vue';
import { computed } from 'vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { update as updateActiveTenant } from '@/routes/active-tenant';

const page = usePage();
const { isMobile } = useSidebar();

const tenancy = computed(() => page.props.tenancy);
const currentTenant = computed(() => tenancy.value?.currentTenant ?? null);
const canSwitchTenant = computed(() => tenancy.value?.canSwitchTenant ?? false);
const campuses = computed(() => tenancy.value?.campuses ?? []);

function selectCampus(tenantId: number | null): void {
    router.put(
        updateActiveTenant().url,
        { tenant_id: tenantId },
        { preserveScroll: true },
    );
}
</script>

<template>
    <SidebarMenu v-if="canSwitchTenant || currentTenant">
        <SidebarMenuItem>
            <DropdownMenu v-if="canSwitchTenant">
                <DropdownMenuTrigger as-child>
                    <SidebarMenuButton
                        size="lg"
                        class="border border-sidebar-border/70 bg-card/60 data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground"
                    >
                        <div
                            class="flex aspect-square size-8 shrink-0 items-center justify-center rounded-lg bg-primary/12 text-primary"
                        >
                            <Building2 v-if="currentTenant" class="size-4" />
                            <Globe v-else class="size-4" />
                        </div>
                        <div
                            class="grid flex-1 text-left text-xs leading-tight"
                        >
                            <span
                                class="truncate font-semibold text-foreground"
                            >
                                {{ currentTenant?.name ?? 'All Campuses' }}
                            </span>
                            <span class="truncate text-muted-foreground">
                                {{
                                    currentTenant?.code ?? 'Global Admin Scope'
                                }}
                            </span>
                        </div>
                        <ChevronsUpDown
                            class="ml-auto size-4 text-muted-foreground"
                        />
                    </SidebarMenuButton>
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    class="w-(--reka-dropdown-menu-trigger-width) min-w-56 rounded-lg"
                    :side="isMobile ? 'bottom' : 'right'"
                    align="start"
                    :side-offset="4"
                >
                    <DropdownMenuLabel class="text-xs text-muted-foreground">
                        Switch School Campus
                    </DropdownMenuLabel>
                    <DropdownMenuItem
                        class="flex cursor-pointer items-center justify-between gap-2"
                        @select="selectCampus(null)"
                    >
                        <div class="flex items-center gap-2">
                            <Globe class="size-4 text-primary" />
                            <div class="flex flex-col">
                                <span class="text-sm font-medium"
                                    >All Campuses</span
                                >
                                <span class="text-xs text-muted-foreground">
                                    View all schools
                                </span>
                            </div>
                        </div>
                        <Check
                            v-if="!currentTenant"
                            class="size-4 text-primary"
                        />
                    </DropdownMenuItem>
                    <DropdownMenuSeparator v-if="campuses.length > 0" />
                    <DropdownMenuItem
                        v-for="campus in campuses"
                        :key="campus.id"
                        class="flex cursor-pointer items-center justify-between gap-2"
                        @select="selectCampus(campus.id)"
                    >
                        <div class="flex min-w-0 items-center gap-2">
                            <Building2
                                class="size-4 shrink-0 text-muted-foreground"
                            />
                            <div class="flex min-w-0 flex-col">
                                <span class="truncate text-sm font-medium">
                                    {{ campus.name }}
                                </span>
                                <span class="text-xs text-muted-foreground">
                                    {{ campus.code }}
                                </span>
                            </div>
                        </div>
                        <Check
                            v-if="currentTenant?.id === campus.id"
                            class="size-4 shrink-0 text-primary"
                        />
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>

            <SidebarMenuButton
                v-else-if="currentTenant"
                size="lg"
                class="cursor-default border border-sidebar-border/70 bg-card/60 hover:bg-card/60"
            >
                <div
                    class="flex aspect-square size-8 shrink-0 items-center justify-center rounded-lg bg-primary/12 text-primary"
                >
                    <Building2 class="size-4" />
                </div>
                <div class="grid flex-1 text-left text-xs leading-tight">
                    <span class="truncate font-semibold text-foreground">
                        {{ currentTenant.name }}
                    </span>
                    <span class="truncate text-muted-foreground">
                        {{ currentTenant.code }}
                    </span>
                </div>
            </SidebarMenuButton>
        </SidebarMenuItem>
    </SidebarMenu>
</template>
