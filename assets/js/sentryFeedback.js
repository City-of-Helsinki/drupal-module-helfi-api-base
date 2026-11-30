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
            formTitle: Drupal.t('Report a problem', {}, {'context': "Feedback"}),
            messageLabel: Drupal.t('Description', {}, {'context': "Feedback"}),
            submitButtonLabel: Drupal.t('Send', {}, {'context': "Feedback"}),
            cancelButtonLabel: Drupal.t('Cancel', {}, {'context': "Feedback"}),
            successMessageText: Drupal.t('Thank you for your feedback!', {}, {'context': "Feedback"}),
            isRequiredLabel: Drupal.t('Required', {}, {'context': "Feedback"}),
            messagePlaceholder: Drupal.t('Tell us what you tried to do and what happened.', {}, {'context': "Feedback"}),
            addScreenshotButtonLabel: Drupal.t('Add a screenshot', {}, {'context': "Feedback"}),
            removeScreenshotButtonLabel: Drupal.t('Remove the screenshot', {}, {'context': "Feedback"})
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
