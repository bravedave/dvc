<?php
/*
 * David Bray
 * BrayWorth Pty Ltd
 * e. david@brayworth.com.au
 * 
 * MIT License
 *
*/  ?>
<form id="<?= $_form = strings::rand() ?>" autocomplete="off">
  <input type="hidden" name="action" value="-system-logon-">
  <div class="modal fade" data-backdrop="static" data-keyboard="false" tabindex="-1" role="dialog"
    id="<?= $_modal = strings::rand() ?>"
    aria-labelledby="<?= $_modal ?>Label" aria-modal="true" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">

      <div class="modal-content">

        <div class="modal-header <?= theme::modalHeader() ?>">
          <h5 class="modal-title" id="<?= $_modal ?>Label">logon</h5>
          <button type="button" class="btn-close" data-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body">

          <div class="mb-2">
            <input type="text" name="u" class="form-control" placeholder="username or email"
              autocomplete="username<?= $this->logonDomain ? ' @' . $this->logonDomain : '' ?>" required>
          </div>

          <div class="mb-2">
            <input type="password" name="p" class="form-control" placeholder="password"
              autocomplete="current-password<?= $this->logonDomain ? ' @' . $this->logonDomain : '' ?>" required>
          </div>

          <div class="mb-2 d-none">
            <input type="text" name="tfa" class="form-control" placeholder="2fa code">
          </div>
        </div>

        <div class="modal-footer">

          <?php if (config::allow_password_recovery) { ?>
            <button type="button" class="btn btn-light" id="<?= $_btnReset = strings::rand() ?>">
              reset password
            </button>
          <?php } ?>

          <button type="submit" class="btn btn-primary">logon</button>
        </div>
      </div>
    </div>
  </div>
  <script>
    (_ => {
      const modal = $('#<?= $_modal ?>');
      const form = $('#<?= $_form ?>');
      let submitting = false;

      modal
        .on('shown.bs.modal', () => {

          <?php if (config::allow_password_recovery) { ?>

            $('#<?= $_btnReset ?>').on('click', e => form.trigger('reset-password'));

            form.on('reset-password', function(e) {
              const _form = $(this);
              const _data = _form.serializeFormJSON();
              const payload = {
                action: '-send-password-',
                u: _data.u,
              };

              _.fetch.post(_.url(), payload).then(d => {

                _.growl(d);
                if ('ack' == d.response) {

                  modal.find('.modal-body')
                    .append(`<div class="alert alert-info">${_.esc(d.message)}</div>`);
                }
              });
            });
          <?php   } ?>

          form.find('input[name="tfa"]').on('keyup', function(e) {

            /**
             * if the keydown is a number and the length is 6
             * then submit the form
             */
            if (/\d/.test(e.key) && this.value.length == 6) {
              form.trigger('submit');
            }
          });

          form.on('submit', function(e) {

            if (submitting) return false;
            submitting = true;
            const submitButton = form.find('[type="submit"]').prop('disabled', true);

            _.fetch.post.form(_.url(), this).then(d => {
              _.growl(d);

              if ('ack' == d.response) {

                if ('required' == d.tfa) {

                  form.find('input[name="tfa"]').parent().removeClass('d-none');

                  form.find('input[name="tfa"]')
                    .prop('required', true)
                    .focus();
                } else if ('fallback-required' == d.tfa) {

                  form.find('input[name="tfa"]').parent().removeClass('d-none');

                  form.find('input[name="tfa"]')
                    .prop('required', true)
                    .focus();

                  const message = form.find('.js-fallback-2fa-message');
                  if (!message.length) {

                    form.find('.modal-body').append(
                      '<div class="alert alert-info js-fallback-2fa-message">Check your email for your six-digit login code.</div>'
                    );
                  }
                } else {

                  modal.modal('hide');
                  window.location.reload();
                }
              } else {

                form.find('.modal-body')
                  .append('<div class="alert alert-danger">failed</div>');
              }
            }).catch(e => {

              form.find('.modal-body')
                .append('<div class="alert alert-danger">failed (2)</div>');
            }).finally(() => {

              submitting = false;
              submitButton.prop('disabled', false);
            });

            return false;
          });

          form.find('input[name="u"]').focus();
        });
    })(_brayworth_);
  </script>
</form>