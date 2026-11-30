-- Application passwords: several per account, each limited to a use. The file
-- of each account is written by the agent (see agent/apps.go), one line per
-- password: "id usage {SHA256}hash".
local DIRECTORY = "/var/lib/mailbox/apps/"

function auth_password_verify(req, pass)
  -- The name becomes a path: only what an address can be.
  if not req.user:match("^[a-z0-9][a-z0-9._+-]*@[a-z0-9.-]+$") or req.user:find("..", 1, true) then
    return dovecot.auth.PASSDB_RESULT_USER_UNKNOWN, "no such password"
  end
  local file = io.open(DIRECTORY .. req.user, "r")
  if not file then
    return dovecot.auth.PASSDB_RESULT_USER_UNKNOWN, "no such password"
  end
  -- They are shown in groups ("abcd-efgh"): accept them as typed.
  local secret = pass:gsub("[ %-]", "")
  local protocol = req.protocol or req.service or ""
  local found = false
  for line in file:lines() do
    local _, usage, hash = line:match("^(%S+) (%S+) (%S+)$")
    if hash and (usage == "all" or usage == protocol) then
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
