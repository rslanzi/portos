<?php

declare(strict_types=1);

namespace App\Domain\Audit\Enums;

enum AuditAction: string
{
    case SignedIn = 'signed_in';
    case WorkspaceSettingsSaved = 'workspace_settings_saved';
    case OperatorAdded = 'operator_added';
    case OperatorRoleChanged = 'operator_role_changed';
    case OperatorRemoved = 'operator_removed';
    case MultiFactorReset = 'multi_factor_reset';
    case CredentialIssued = 'credential_issued';
    case CredentialRevoked = 'credential_revoked';
    case ProductSaved = 'product_saved';
    case InstallationSaved = 'installation_saved';
    case CustomerAccountEnabled = 'customer_account_enabled';
    case CustomerAccountDisabled = 'customer_account_disabled';
    case AttachmentDownloaded = 'attachment_downloaded';
    case InfectedFileRemoved = 'infected_file_removed';

    public function label(): string
    {
        return match ($this) {
            self::SignedIn => __('Signed in'),
            self::WorkspaceSettingsSaved => __('Workspace settings saved'),
            self::OperatorAdded => __('Operator added'),
            self::OperatorRoleChanged => __('Operator role changed'),
            self::OperatorRemoved => __('Operator removed'),
            self::MultiFactorReset => __('Second factor reset'),
            self::CredentialIssued => __('Credential issued'),
            self::CredentialRevoked => __('Credential revoked'),
            self::ProductSaved => __('Product saved'),
            self::InstallationSaved => __('Installation saved'),
            self::CustomerAccountEnabled => __('Customer enabled'),
            self::CustomerAccountDisabled => __('Customer disabled'),
            self::AttachmentDownloaded => __('Attachment downloaded'),
            self::InfectedFileRemoved => __('Infected file removed'),
        };
    }
}
