((Drupal, drupalSettings, once) => {
  let feedbackPromise = null;

  const loadFeedback = (Sentry) => {
    if (!feedbackPromise) {
      feedbackPromise = Sentry.lazyLoadIntegration('feedbackIntegration').then(
        (feedbackIntegration) => {
          const feedback = feedbackIntegration({
            autoInject: false,
            colorScheme: 'system',
            showBranding: false,
            showName: false,
            showEmail: false,
            formTitle: Drupal.t('Report a problem'),
            messageLabel: Drupal.t('Description'),
            submitButtonLabel: Drupal.t('Send'),
            cancelButtonLabel: Drupal.t('Cancel'),
            successMessageText: Drupal.t('Thank you for your feedback!'),
            isRequiredLabel: Drupal.t('Required'),
            messagePlaceholder: Drupal.t('Tell us what went wrong'),
            addScreenshotButtonLabel: Drupal.t('Add a screenshot'),
            removeScreenshotButtonLabel: Drupal.t('Remove the screenshot')
          });
          Sentry.addIntegration(feedback);
          return feedback;
        },
      );
    }
    return feedbackPromise;
  };

  Drupal.behaviors.helfiSentryFeedback = {
    attach(context) {
      // Read Sentry at call time: the SDK may load after this file.
      const { Sentry } = window;
      if (
        !drupalSettings.raven ||
        typeof Sentry?.lazyLoadIntegration !== 'function' ||
        !Sentry.getClient()?.getDsn()
      ) {
        return;
      }

      // Send the logged-in user's id with feedback and errors.
      const uid = Number(drupalSettings.user?.uid ?? 0);
      if (uid > 0) {
        Sentry.setUser({ id: String(uid) });
      }

      once('sentry-feedback', '.js-sentry-feedback', context).forEach(
        (button) => {
          button.addEventListener('click', (event) => event.preventDefault());
          loadFeedback(Sentry)
            .then((feedback) => {
              feedback.attachTo(button);
              button.disabled = false;
            })
            .catch(() => {
              // Integration couldn't load (network or CSP).
              button.hidden = true;
            });
        },
      );
    },
  };
})(Drupal, drupalSettings, once);
