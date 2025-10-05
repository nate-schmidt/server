# View-Only File Sharing Feature

## Overview

This feature allows users to view supported file types in the browser when a share has download permissions disabled, without being able to download the files. This provides a secure way to share files for viewing purposes while preventing unauthorized downloads.

## Configuration

### System Configuration

The feature is controlled by the `allowed_view_extensions` system configuration option:

```php
'allowed_view_extensions' => [
    'jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp', 'tiff',
    'mp4', 'webm', 'ogg', 'avi', 'mov', 'wmv', 'flv',
    'pdf', 'txt', 'md', 'rtf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'
]
```

This configuration determines which file extensions are allowed for view-only access when download permissions are disabled.

## Implementation Details

### Backend Components

#### 1. DAV Layer (`apps/dav/lib/DAV/ViewOnlyPlugin.php`)

The DAV plugin checks share attributes and allows view-only access for supported file types:

- Checks if download permission is disabled
- Verifies if the request is a preview request (via User-Agent or X-NC-Preview header)
- Validates file extension against allowed list
- Allows access for supported file types, blocks others

#### 2. Files Sharing Layer (`apps/files_sharing/lib/ViewOnly.php`)

Handles view-only restrictions for file sharing operations:

- Checks shared storage instances
- Validates download permissions from share attributes
- Allows view-only access for supported file extensions

#### 3. Public Preview Controller (`apps/files_sharing/lib/Controller/PublicPreviewController.php`)

Updated to support view-only access:

- Modified `getPreview()` method to check file extensions
- Updated `directLink()` method for view-only files
- Added `isAllowedForViewOnly()` helper method

#### 4. Template Provider (`apps/files_sharing/lib/DefaultPublicShareTemplateProvider.php`)

Enhanced public share template rendering:

- Added view-only support in header actions
- Provides "View" action instead of "Download" for view-only files
- Updated direct link generation for view-only access

### Frontend Components

#### Share Model (`apps/files_sharing/src/models/Share.ts`)

Enhanced with view-only capabilities:

- Fixed `hasDownloadPermission` getter logic
- Added `canViewOnly` getter to check if file can be viewed in view-only mode
- Validates file extensions against allowed list

## Usage

### For Administrators

1. Configure allowed file extensions in `config.php`:
   ```php
   'allowed_view_extensions' => ['jpg', 'png', 'pdf', 'txt', 'mp4']
   ```

### For Users

1. Create a share with download permissions disabled
2. Supported file types will be viewable in the browser
3. Unsupported file types will show an access denied message
4. Download functionality remains disabled for all files

## Security Considerations

- View-only access is only granted for preview requests with proper headers
- File extensions are validated against a configurable whitelist
- Download functionality remains completely disabled
- Preview requests are cached for shorter periods (15 minutes vs 24 hours)

## Testing

### Unit Tests

- `apps/files_sharing/tests/lib/ViewOnlyTest.php` - Tests view-only functionality
- `apps/dav/tests/unit/DAV/ViewOnlyPluginTest.php` - Tests DAV plugin behavior
- `apps/files_sharing/tests/Controller/ShareControllerTest.php` - Tests template provider

### Test Scenarios

1. **Supported file types**: JPG, PNG, PDF files should be viewable when download is disabled
2. **Unsupported file types**: EXE, ZIP files should be blocked even in view-only mode
3. **Non-preview requests**: Direct file access should be blocked for view-only shares
4. **Download enabled**: Normal download behavior should work as before

## API Changes

### New Configuration Option

- `allowed_view_extensions` - Array of file extensions allowed for view-only access

### Modified Endpoints

- `/public.php/webdav/` - DAV endpoint now supports view-only access
- `/public.php/preview/` - Preview endpoint validates file extensions
- `/public.php/directlink/` - Direct link endpoint supports view-only files

## Migration Notes

- Existing shares with download disabled will automatically support view-only access for supported file types
- No database migration required
- Configuration is optional and defaults to a comprehensive list of common file types

## Future Enhancements

- Support for MIME type-based validation in addition to file extensions
- Per-user or per-group view-only permissions
- Integration with document collaboration features
- Enhanced preview capabilities for additional file types
