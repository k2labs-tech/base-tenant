<x-base-tenant::app-layout>
    {{-- Arriba del todo mientras haga falta, y desaparece solo cuando la
         cuenta termina o lo descarta: una lista con todo tachado ocupa el
         mejor sitio de la página para recordar trabajo ya hecho. --}}
    <div class="mb-6">
        <livewire:base-tenant.onboarding.checklist />
    </div>

    {{-- Demo figures: a host dashboard replaces them with its own stats. --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <x-base-tenant::stat
            :label="__('base-tenant::app.dashboard.stats.total_revenue')"
            value="$12,345"
            icon="currency-dollar"
            :hint="__('base-tenant::app.dashboard.stats.from_last_month', ['percent' => 12])"
        />

        <x-base-tenant::stat
            :label="__('base-tenant::app.dashboard.stats.active_users')"
            value="2,543"
            icon="users"
            :hint="__('base-tenant::app.dashboard.stats.from_last_week', ['percent' => 8])"
        />

        <x-base-tenant::stat
            :label="__('base-tenant::app.dashboard.stats.conversion_rate')"
            value="24.7%"
            icon="chart-bar"
            :hint="__('base-tenant::app.dashboard.stats.from_last_week', ['percent' => -3])"
        />

        <x-base-tenant::stat
            :label="__('base-tenant::app.dashboard.stats.avg_session')"
            value="4m 23s"
            icon="clock"
            :hint="__('base-tenant::app.dashboard.stats.no_change')"
        />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content Area -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Chart Card -->
            <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm p-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('base-tenant::app.dashboard.revenue_overview') }}</h3>
                    <div class="flex items-center space-x-2">
                        <button class="px-3 py-1.5 text-xs font-medium text-zinc-600 dark:text-zinc-300 bg-zinc-100 dark:bg-zinc-800 rounded-lg hover:bg-zinc-200 dark:hover:bg-zinc-700 transition-colors">
                            {{ __('base-tenant::app.dashboard.periods.week') }}
                        </button>
                        <button class="px-3 py-1.5 text-xs font-medium text-white bg-accent-600 rounded-lg hover:bg-accent-700 transition-colors">
                            {{ __('base-tenant::app.dashboard.periods.month') }}
                        </button>
                        <button class="px-3 py-1.5 text-xs font-medium text-zinc-600 dark:text-zinc-300 bg-zinc-100 dark:bg-zinc-800 rounded-lg hover:bg-zinc-200 dark:hover:bg-zinc-700 transition-colors">
                            {{ __('base-tenant::app.dashboard.periods.year') }}
                        </button>
                    </div>
                </div>
                <!-- Placeholder for chart -->
                <div class="h-64 bg-zinc-50 dark:bg-zinc-950 rounded-lg flex items-center justify-center">
                    <span class="text-zinc-400 dark:text-zinc-500">{{ __('base-tenant::app.dashboard.chart_placeholder') }}</span>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm">
                <div class="px-6 py-4 border-b border-zinc-200 dark:border-zinc-700">
                    <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('base-tenant::app.dashboard.recent_activity') }}</h3>
                </div>
                <div class="p-6 space-y-4">
                    <!-- Activity Item -->
                    <div class="flex items-start space-x-3">
                        <div class="shrink-0 w-2 h-2 bg-accent-500 rounded-full mt-2"></div>
                        <div class="flex-1">
                            <p class="text-sm text-zinc-900 dark:text-white">
                                <span class="font-medium">Sarah Chen</span> completed the onboarding process
                            </p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">2 hours ago</p>
                        </div>
                    </div>
                    <!-- Activity Item -->
                    <div class="flex items-start space-x-3">
                        <div class="shrink-0 w-2 h-2 bg-success rounded-full mt-2"></div>
                        <div class="flex-1">
                            <p class="text-sm text-zinc-900 dark:text-white">
                                <span class="font-medium">New subscription</span> from Tech Corp
                            </p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">4 hours ago</p>
                        </div>
                    </div>
                    <!-- Activity Item -->
                    <div class="flex items-start space-x-3">
                        <div class="shrink-0 w-2 h-2 bg-info rounded-full mt-2"></div>
                        <div class="flex-1">
                            <p class="text-sm text-zinc-900 dark:text-white">
                                <span class="font-medium">System update</span> completed successfully
                            </p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">Yesterday at 11:00 PM</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar Content -->
        <div class="space-y-6">
            <!-- Quick Actions -->
            <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm p-6">
                <h3 class="text-lg font-semibold text-zinc-900 dark:text-white mb-4">{{ __('base-tenant::app.dashboard.quick_actions') }}</h3>
                <div class="space-y-3">
                    <button class="w-full px-4 py-2.5 bg-accent-600 text-white rounded-lg hover:bg-accent-700 transition-colors flex items-center justify-center space-x-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                        </svg>
                        <span>{{ __('base-tenant::app.dashboard.create_new_project') }}</span>
                    </button>
                    <button class="w-full px-4 py-2.5 bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200 rounded-lg hover:bg-zinc-200 dark:hover:bg-zinc-700 transition-colors">
                        {{ __('base-tenant::app.dashboard.invite_team_member') }}
                    </button>
                    <button class="w-full px-4 py-2.5 bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200 rounded-lg hover:bg-zinc-200 dark:hover:bg-zinc-700 transition-colors">
                        {{ __('base-tenant::app.dashboard.generate_report') }}
                    </button>
                </div>
            </div>

            <!-- Team Members -->
            <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('base-tenant::app.dashboard.team_members') }}</h3>
                    <a href="#" class="text-sm text-accent-600 dark:text-accent-400 hover:text-accent-700 dark:hover:text-accent-300">{{ __('base-tenant::app.dashboard.view_all') }}</a>
                </div>
                <div class="space-y-3">
                    <!-- Team Member -->
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-accent-100 dark:bg-accent-900/40 rounded-full flex items-center justify-center">
                            <span class="text-accent-600 dark:text-accent-400 font-medium text-sm">JD</span>
                        </div>
                        <div class="flex-1">
                            <p class="text-sm font-medium text-zinc-900 dark:text-white">John Doe</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('base-tenant::app.dashboard.roles.admin') }}</p>
                        </div>
                        <span class="w-2 h-2 bg-success rounded-full"></span>
                    </div>
                    <!-- Team Member -->
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-info/10 rounded-full flex items-center justify-center">
                            <span class="text-info font-medium text-sm">SC</span>
                        </div>
                        <div class="flex-1">
                            <p class="text-sm font-medium text-zinc-900 dark:text-white">Sarah Chen</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('base-tenant::app.dashboard.roles.developer') }}</p>
                        </div>
                        <span class="w-2 h-2 bg-success rounded-full"></span>
                    </div>
                    <!-- Team Member -->
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-warning/10 rounded-full flex items-center justify-center">
                            <span class="text-warning font-medium text-sm">MJ</span>
                        </div>
                        <div class="flex-1">
                            <p class="text-sm font-medium text-zinc-900 dark:text-white">Mike Johnson</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('base-tenant::app.dashboard.roles.designer') }}</p>
                        </div>
                        <span class="w-2 h-2 bg-zinc-300 rounded-full"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-base-tenant::app-layout>
