import DashboardLayout from '@/layouts/dashboard/DashboardLayout'

import AdminDashboardView from '@/views/admin/dashboard/DashboardView'
import AgentDashboardView from '@/views/agent/dashboard/DashboardView'
import FollowupDashboardView from '@/views/followup/dashboard/DashboardView'
import MarketerDashboardView from '@/views/marketer/dashboard/DashboardView'
import FollowupManagerDashboardView from '@/views/followup-manager/dashboard/DashboardView'

export default [
    {
        path: '/dashboard',
        component: DashboardLayout,
        meta: {
            middleware: [ 'auth' ]
        },
        children: [
            {
                name: 'pages.dashboard.admin',
                path: 'admin',
                component: AdminDashboardView,
                meta: {
                    middleware: [ 'auth' ],
                    roles: [ 'admin' ]
                }
            },
            {
                name: 'pages.dashboard.agent',
                path: 'agent',
                component: AgentDashboardView,
                meta: {
                    middleware: [ 'auth' ],
                    roles: [ 'agent' ]
                }
            },
            {
                name: 'pages.dashboard.followup',
                path: 'followup',
                component: FollowupDashboardView,
                meta: {
                    middleware: [ 'auth' ],
                    roles: [ 'followup' ]
                }
            },
            {
                name: 'pages.dashboard.marketer',
                path: 'marketer',
                component: MarketerDashboardView,
                meta: {
                    middleware: [ 'auth' ],
                    roles: [ 'marketer' ]
                }
            },
            {
                name: 'pages.dashboard.followup-manager',
                path: 'followup-manager',
                component: FollowupManagerDashboardView,
                meta: {
                    middleware: [ 'auth' ],
                    roles: [ 'followup-manager' ]
                }
            }
        ]
        
    }
]