"use strict";

(() => {
  const { MediaUpload, MediaUploadCheck } = wp.blockEditor;
  const { Button } = wp.components;
  const { useDispatch, useSelect } = wp.data;
  const { createElement: el, createPortal, useEffect, useRef, useState } = wp.element;
  const { decodeEntities } = wp.htmlEntities;
  const { registerPlugin } = wp.plugins;

  function ImagePreview({ id, alt }) {
    const media = useSelect((select) => select("core").getMedia(id), [id]);
    const src = media?.media_details?.sizes?.thumbnail?.source_url || media?.source_url;
    return src ? el("img", { src, alt: media.alt_text || alt, draggable: false }) : null;
  }

  function ImageName({ id, featured }) {
    const media = useSelect((select) => select("core").getMedia(id), [id]);
    const title = decodeEntities(media?.title?.rendered || "").trim();
    const name = title || media?.media_details?.file?.split("/").pop() || "Image";

    return el("div", { className: "ecwt-image-label" },
      el("span", { className: "ecwt-image-name", title: name }, name),
      featured ? el("span", { className: "ecwt-image-featured-tag" }, "Featured") : null
    );
  }

  function ImagePicker({ ids, multiple = false, onSelect, label }) {
    return el(MediaUploadCheck, null, el(MediaUpload, {
      allowedTypes: ["image"],
      multiple: multiple ? "add" : false,
      value: multiple ? ids : ids[0],
      onSelect,
      render: ({ open }) => el(Button, { variant: "secondary", onClick: open }, label),
    }));
  }

  function ProductImages() {
    const { featured, savedImages } = useSelect((select) => {
      const editor = select("core/editor");
      return {
        featured: editor.getEditedPostAttribute("featured_media"),
        savedImages: editor.getEditedPostAttribute("ecwt_product_images"),
      };
    }, []);
    const { editPost } = useDispatch("core/editor");
    const drag = useRef(null);
    const [preview, setPreview] = useState(null);
    const images = [...new Set([featured, ...(savedImages || [])].filter(Boolean))];

    function updateGallery(ids) {
      const orderedIds = [...new Set(ids)];
      editPost({ ecwt_product_images: orderedIds, featured_media: orderedIds[0] || 0 });
    }

    function moveImage(id, position) {
      const order = images.filter((imageId) => imageId !== id);
      if (order.length === images.length) return;
      order.splice(position, 0, id);
      updateGallery(order);
    }

    function endDrag() {
      drag.current = null;
      setPreview(null);
    }

    useEffect(() => {
      function cancelWithEscape(event) {
        if (event.key !== "Escape" || !drag.current) return;
        event.preventDefault();
        event.stopPropagation();
        endDrag();
      }

      document.addEventListener("keydown", cancelWithEscape, true);
      return () => document.removeEventListener("keydown", cancelWithEscape, true);
    }, []);

    function getDestination(event, start) {
      const bounds = start.list.getBoundingClientRect();
      if (event.clientX < bounds.left || event.clientX > bounds.right ||
          event.clientY < bounds.top - 8 || event.clientY > bounds.bottom + 8) return null;

      const pointerY = event.clientY - bounds.top;
      const nextRow = start.rows.findIndex((row) => pointerY < row.top + row.height / 2);
      const slot = nextRow === -1 ? start.rows.length : nextRow;
      return slot > start.position ? slot - 1 : slot;
    }

    function getRowShift(position) {
      if (!preview || preview.destination === null) return undefined;
      const { position: source, destination, spacing } = preview;
      if (position >= destination && position < source) return spacing + "px";
      if (position <= destination && position > source) return -spacing + "px";
      return undefined;
    }

    return el("div", { className: "ecwt-images-content" },
      el("section", { className: "ecwt-standalone-featured-image" },
        el("h2", null, "Featured Image"),
        featured ? el(ImagePreview, { id: featured, alt: "Featured image" }) : null,
        el("div", { className: "ecwt-image-actions" },
          el(ImagePicker, {
            ids: featured ? [featured] : [],
            label: featured ? "Replace featured image" : "Set featured image",
            onSelect: (image) => editPost({ featured_media: Number(image.id) }),
          }),
          featured ? el(Button, { variant: "tertiary", onClick: () => editPost({ featured_media: 0 }) }, "Remove") : null
        )
      ),
      el("section", null,
        el("h2", null, "Product Images"),
        el(ImagePicker, {
          ids: [],
          multiple: true,
          label: "Add Images",
          onSelect: (media) => updateGallery([...images, ...media.map((image) => Number(image.id))]),
        }),
        images.length > 1 ? el("p", { className: "ecwt-image-sort-hint" }, "Drag to reorder. The first image is featured.") : null,
        images.length ? el("ol", { className: preview ? "ecwt-image-list ecwt-image-list-sorting" : "ecwt-image-list" },
          images.map((id, position) => el("li", {
            key: id,
            "data-image-id": id,
            className: preview?.id === id ? "ecwt-image-sort-source" : undefined,
            style: { "--ecwt-sort-shift": getRowShift(position) },
          },
            el("span", {
              className: "ecwt-image-grip",
              "aria-hidden": true,
              onPointerDown: (event) => {
                if (event.button !== 0 || images.length < 2 || drag.current) return;
                const grip = event.currentTarget;
                const rect = grip.closest("li").getBoundingClientRect();
                const list = grip.closest("ol");
                const bounds = list.getBoundingClientRect();
                const rows = [...list.children].map((row) => {
                  const box = row.getBoundingClientRect();
                  return { top: box.top - bounds.top, height: box.height };
                });
                const spacing = rect.height + parseFloat(getComputedStyle(list).rowGap);
                drag.current = { id, position, rect, startY: event.clientY, list, rows, spacing, moved: false };
                grip.setPointerCapture(event.pointerId);
              },
              onPointerMove: (event) => {
                const start = drag.current;
                if (start?.id !== id) return;
                const offset = event.clientY - start.startY;
                if (!start.moved && Math.abs(offset) < 4) return;
                start.moved = true;
                const destination = getDestination(event, start);
                const target = destination === null ? null : start.rows[destination];
                const dropTop = target && start.list.getBoundingClientRect().top + target.top +
                  (destination > position ? target.height - start.rect.height : 0);
                setPreview({ id, position, rect: start.rect, offset, destination, spacing: start.spacing, dropTop });
              },
              onPointerUp: (event) => {
                const start = drag.current;
                if (start?.id !== id) return;
                const destination = start.moved ? getDestination(event, start) : null;
                if (destination !== null && destination !== position) moveImage(id, destination);
                endDrag();
              },
              onPointerCancel: endDrag,
              onLostPointerCapture: endDrag,
            }, "⠿"),
            el("div", { className: "ecwt-image-thumbnail" }, el(ImagePreview, { id, alt: "Product image " + (position + 1) })),
            el("div", null,
              el(ImageName, { id, featured: position === 0 }),
              el("div", { className: "ecwt-image-actions" },
                el(Button, {
                  variant: "tertiary", disabled: position === 0,
                  label: "Move image " + (position + 1) + " up",
                  onClick: () => moveImage(id, position - 1),
                }, "↑"),
                el(Button, {
                  variant: "tertiary", disabled: position === images.length - 1,
                  label: "Move image " + (position + 1) + " down",
                  onClick: () => moveImage(id, position + 1),
                }, "↓"),
                el(Button, {
                  variant: "tertiary",
                  label: "Remove image " + (position + 1),
                  onClick: () => updateGallery(images.filter((imageId) => imageId !== id)),
                }, "Remove")
              )
            )
          ))
        ) : null,
        preview ? createPortal(el("div", { "aria-hidden": true },
          preview.destination !== null ? el("div", {
            className: "ecwt-image-sort-slot",
            style: { left: preview.rect.left, top: preview.dropTop, width: preview.rect.width, height: preview.rect.height },
          }, preview.destination === 0 ? "Make featured" : "Drop here") : null,
          el("div", {
            className: "ecwt-image-sort-preview",
            style: {
              left: preview.rect.left,
              top: preview.rect.top + preview.offset,
              width: preview.rect.width,
              height: preview.rect.height,
            },
          },
            el("span", { className: "ecwt-image-grip" }, "⠿"),
            el("div", { className: "ecwt-image-thumbnail" }, el(ImagePreview, { id: preview.id, alt: "" })),
            el(ImageName, { id: preview.id, featured: (preview.destination ?? preview.position) === 0 })
          )
        ), document.body) : null
      )
    );
  }

  // Core exposes sidebar panels, while the Product and Block tab bar is owned by the editor.
  function ProductImagesTab() {
    const [mounts, setMounts] = useState(null);
    const [open, setOpen] = useState(false);

    useEffect(() => {
      const editor = document.getElementById("editor");
      let activeMounts = null;

      function syncTabs() {
        const tabList = editor?.querySelector(".editor-sidebar__panel-tabs [role='tablist']");
        const panels = tabList?.closest(".interface-interface-skeleton__sidebar")?.querySelector(".editor-sidebar__panel");
        if (activeMounts && activeMounts.tab.parentNode === tabList && activeMounts.panel.parentNode === panels) return;
        activeMounts?.tab.remove();
        activeMounts?.panel.remove();
        activeMounts = null;
        setOpen(false);
        if (tabList && panels) {
          const tab = document.createElement("span");
          tab.className = "ecwt-images-tab-mount";
          const panel = document.createElement("div");
          panel.id = "ecwt-images-panel";
          panel.setAttribute("role", "tabpanel");
          panel.setAttribute("aria-labelledby", "ecwt-images-tab");
          panel.hidden = true;
          tabList.append(tab);
          panels.append(panel);
          activeMounts = { tabList, panels, tab, panel };
        }
        setMounts(activeMounts);
      }

      if (!editor) return;
      const observer = new MutationObserver(syncTabs);
      observer.observe(editor, { childList: true, subtree: true });
      syncTabs();
      return () => {
        observer.disconnect();
        activeMounts?.tab.remove();
        activeMounts?.panel.remove();
      };
    }, []);

    useEffect(() => {
      if (!mounts) return;
      function closeOnCoreTab(event) {
        if (event.target.closest("[data-tab-id]")) setOpen(false);
      }
      function moveFocus(event) {
        const tabs = [...mounts.tabList.querySelectorAll("[role='tab']")];
        const current = tabs.indexOf(event.target.closest("[role='tab']"));
        if (current < 0) return;
        const next = {
          ArrowLeft: (current + tabs.length - 1) % tabs.length,
          ArrowRight: (current + 1) % tabs.length,
          Home: 0,
          End: tabs.length - 1,
        }[event.key];
        if (next === undefined) return;
        event.preventDefault();
        event.stopPropagation();
        tabs[next].focus();
      }
      mounts.tabList.addEventListener("click", closeOnCoreTab);
      mounts.tabList.addEventListener("keydown", moveFocus, true);
      return () => {
        mounts.tabList.removeEventListener("click", closeOnCoreTab);
        mounts.tabList.removeEventListener("keydown", moveFocus, true);
      };
    }, [mounts]);

    useEffect(() => {
      if (!mounts || !open) return;
      const selected = mounts.tabList.querySelector("[data-tab-id][aria-selected='true']");
      const oldTabIndex = selected?.getAttribute("tabindex");
      selected?.setAttribute("aria-selected", "false");
      selected?.setAttribute("tabindex", "-1");
      mounts.tabList.classList.add("ecwt-images-active");
      mounts.panels.classList.add("ecwt-images-active");
      mounts.panel.hidden = false;
      return () => {
        mounts.tabList.classList.remove("ecwt-images-active");
        mounts.panels.classList.remove("ecwt-images-active");
        mounts.panel.hidden = true;
        if (selected?.isConnected && !mounts.tabList.querySelector("[data-tab-id][aria-selected='true']")) {
          selected.setAttribute("aria-selected", "true");
          if (oldTabIndex === null) selected.removeAttribute("tabindex");
          else selected.setAttribute("tabindex", oldTabIndex);
        }
      };
    }, [mounts, open]);

    if (!mounts) return null;
    return [
      createPortal(el("button", {
        type: "button",
        id: "ecwt-images-tab",
        className: "ecwt-images-tab",
        role: "tab",
        "aria-selected": open,
        "aria-controls": "ecwt-images-panel",
        tabIndex: open ? 0 : -1,
        onClick: () => setOpen(true),
      }, "Images"), mounts.tab, "images-tab"),
      createPortal(open ? el(ProductImages) : null, mounts.panel, "images-panel"),
    ];
  }

  wp.data.dispatch("core/editor").removeEditorPanel("featured-image");
  registerPlugin("ecwt-product-images", { render: ProductImagesTab });
})();
