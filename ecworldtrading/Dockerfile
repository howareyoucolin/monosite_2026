FROM wordpress:php8.2-apache

# Keep the bind-mounted site tree limited to its own theme.
RUN rm -rf /usr/src/wordpress/wp-content/themes/* \
           /usr/src/wordpress/wp-content/plugins/*
