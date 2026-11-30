-- Application passwords: several per account, each limited to a use. The file
-- is written by the agent (see agent/apps.go): "address id usage {SHA256}hash".
local FILE = "/var/lib/mailbox/app-passwords"

function auth_password_verify(req, pass)
  local file = io.open(FILE, "r")
  if not file then
    return dovecot.auth.PASSDB_RESULT_USER_UNKNOWN, "no such password"
  end
  -- They are shown in groups ("abcd-efgh"): accept them as typed.
  local secret = pass:gsub("[ %-]", "")
  local protocol = req.protocol or req.service or ""
  local found = false
  for line in file:lines() do
    local address, _, usage, hash = line:match("^(%S+) (%S+) (%S+) (%S+)$")
    if address == req.user and (usage == "all" or usage == protocol) then
      if req:password_verify(hash, secret) == 1 then
        found = true
        break
      end
    end
  end
  file:close()
  if found then
    return dovecot.auth.PASSDB_RESULT_OK, {}
  end
  return dovecot.auth.PASSDB_RESULT_USER_UNKNOWN, "no such password"
end
