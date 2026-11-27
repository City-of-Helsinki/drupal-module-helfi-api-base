((Drupal, drupalSettings, Sentry) => {
  if (!drupalSettings?.raven?.options?.dsn) {
    return;
  }
  Sentry.lazyLoadIntegration('feedbackIntegration')
    .then((feedbackIntegration) => {
      Sentry.addIntegration(feedbackIntegration({
        // AutoInject adds the floating feedback button.
        autoInject: true,
        colorScheme: 'system',
        showBranding: false,
        triggerLabel: Drupal.t('Give feedback'),
        formTitle: Drupal.t('Give feedback'),
        nameLabel: Drupal.t('Name'),
        emailLabel: Drupal.t('Email'),
        messageLabel: Drupal.t('Description'),
        submitButtonLabel: Drupal.t('Send'),
        cancelButtonLabel: Drupal.t('Cancel'),
        successMessageText: Drupal.t('Thank you for your feedback!'),
      }));
    })
    .catch(() => {
      console.error('Unable to set up sentry feedback system.')
    });

})(Drupal, drupalSettings, window.Sentry);
