import '@mdi/font/css/materialdesignicons.css';
import 'vuetify/styles';
import { createVuetify } from 'vuetify';
import * as components from 'vuetify/components';
import * as directives from 'vuetify/directives';

export default createVuetify({
    components,
    directives,
    theme: {
        defaultTheme: 'light',
        themes: {
            light: {
                dark: false,
                colors: {
                    primary: '#1d63dc',
                    secondary: '#0f2544',
                    background: '#f4f7fb',
                    surface: '#ffffff',
                    'surface-variant': '#f1f5f9',
                    success: '#16a34a',
                    warning: '#d97706',
                    error: '#dc2626',
                    info: '#0284c7',
                },
            },
        },
    },
    defaults: {
        VCard: {
            elevation: 0,
            rounded: 'lg',
            border: true,
        },
        VBtn: {
            rounded: 'lg',
            style: 'text-transform: none; letter-spacing: normal;',
        },
        VTextField: {
            variant: 'outlined',
            density: 'comfortable',
            color: 'primary',
            hideDetails: 'auto',
        },
        VSelect: {
            variant: 'outlined',
            density: 'comfortable',
            color: 'primary',
            hideDetails: 'auto',
        },
        VTextarea: {
            variant: 'outlined',
            density: 'comfortable',
            color: 'primary',
            hideDetails: 'auto',
        },
        VAutocomplete: {
            variant: 'outlined',
            density: 'comfortable',
            color: 'primary',
            hideDetails: 'auto',
        },
        VAlert: {
            variant: 'tonal',
            rounded: 'lg',
        },
        VChip: {
            rounded: 'pill',
        },
        VDialog: {
            maxWidth: 520,
        },
    },
});
