# Changelog

This changelog records the LiveBuzz changes made to this copy of J2XML. Earlier
upstream release history is not included in this repository.

## 3.10.233-beta3-livebuzz

- Fixed exports of custom modules containing images. When image export is
  enabled, J2XML now finds image references in module content and includes the
  corresponding local image files in the XML. Previously, the module HTML was
  exported with its image paths, but the image files were omitted.
- Image export and import remain separate options. Enable image export on the
  source site and image import on the destination site to transfer the files.

## Earlier LiveBuzz changes based on 3.10.233-beta1

- Preserved empty XML values as empty strings during import, including values
  with attributes, and normalised empty or null `created_by_alias` and `notes`
  fields to empty strings.
- Rebuilt the installation package with the component, libraries and plugins
  in separate archives containing their installer manifests at the archive
  root. This also included the previously empty XML-RPC library archive.
- Added the `livebuzz` version suffix to distinguish this maintained package
  from the earlier J2XML build.

The separate Joomla ArticleModel hotfix is not part of this package.
