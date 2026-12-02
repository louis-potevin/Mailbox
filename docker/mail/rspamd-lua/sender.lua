-- Signed-in users may only write in the name of their own addresses: the
-- From line a recipient sees must be one of the addresses Postfix lets the
-- login send as (/etc/postfix/sender_logins: "address login").
local logins = rspamd_config:add_map({
  type = 'map',
  url = '/etc/postfix/sender_logins',
  description = 'Addresses each login may send as',
})

rspamd_config:register_symbol({
  name = 'MAILBOX_FROM_NOT_OWNED',
  type = 'prefilter',
  priority = 10,
  callback = function(task)
    local user = task:get_user()
    if not user then return end
    local from = task:get_from('mime')
    local address = from and #from == 1 and from[1].addr and string.lower(from[1].addr) or nil
    local owner = address and logins and logins:get_key(address)
    if not owner or string.lower(owner) ~= string.lower(user) then
      task:set_pre_result('reject', 'The From address must be one of your own addresses.', 'mailbox')
    end
  end,
})
