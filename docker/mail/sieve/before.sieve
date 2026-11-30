# Runs before every user's own rules: what Rspamd marked as spam, and senders
# blocked for everyone with the "junk" action (header added by Postfix), go
# to Junk.
require ["fileinto"];

if anyof (header :is "X-Spam" "Yes", header :is "X-Mailbox-Blocked" "yes") {
  fileinto "Junk";
  stop;
}
