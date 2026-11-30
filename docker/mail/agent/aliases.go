package main

import "context"

// Other addresses of an account: it receives their mail, and may send as them.

type alias struct {
	Address string `json:"address"`
	Alias   string `json:"alias"`
}

func (a alias) check() error {
	if err := checkAddress(a.Address); err != nil {
		return err
	}
	return checkAddress(a.Alias)
}

func createAlias(ctx context.Context, in alias) (empty, error) {
	if err := in.check(); err != nil {
		return empty{}, err
	}
	return accountCommand(ctx, "", "alias", in.Address, in.Alias)
}

func deleteAlias(ctx context.Context, in alias) (empty, error) {
	if err := in.check(); err != nil {
		return empty{}, err
	}
	return accountCommand(ctx, "", "unalias", in.Address, in.Alias)
}
