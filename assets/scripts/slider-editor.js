/******/ (() => { // webpackBootstrap
/******/ 	"use strict";
/******/ 	var __webpack_modules__ = ({

/***/ "./src/scripts/slider-editor/components/App.tsx"
/*!******************************************************!*\
  !*** ./src/scripts/slider-editor/components/App.tsx ***!
  \******************************************************/
(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

__webpack_require__.r(__webpack_exports__);
/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   App: () => (/* binding */ App)
/* harmony export */ });
/* harmony import */ var _wordpress_element__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! @wordpress/element */ "@wordpress/element");
/* harmony import */ var _wordpress_element__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_wordpress_element__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__(/*! @wordpress/i18n */ "@wordpress/i18n");
/* harmony import */ var _wordpress_i18n__WEBPACK_IMPORTED_MODULE_1___default = /*#__PURE__*/__webpack_require__.n(_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__);
/* harmony import */ var _messages__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__(/*! ../messages */ "./src/scripts/slider-editor/messages.ts");
/* harmony import */ var _model__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__(/*! ../model */ "./src/scripts/slider-editor/model.ts");
/* harmony import */ var _Control__WEBPACK_IMPORTED_MODULE_4__ = __webpack_require__(/*! ./Control */ "./src/scripts/slider-editor/components/Control.tsx");
function _typeof(o) { "@babel/helpers - typeof"; return _typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (o) { return typeof o; } : function (o) { return o && "function" == typeof Symbol && o.constructor === Symbol && o !== Symbol.prototype ? "symbol" : typeof o; }, _typeof(o); }
function _defineProperty(e, r, t) { return (r = _toPropertyKey(r)) in e ? Object.defineProperty(e, r, { value: t, enumerable: !0, configurable: !0, writable: !0 }) : e[r] = t, e; }
function _toPropertyKey(t) { var i = _toPrimitive(t, "string"); return "symbol" == _typeof(i) ? i : i + ""; }
function _toPrimitive(t, e) { if ("object" != _typeof(t) || !t) return t; var r; if ("undefined" != typeof Symbol && void 0 !== (r = t[Symbol.toPrimitive])) { var i = r.call(t, e || "default"); if ("object" != _typeof(i)) return i; throw new TypeError("@@toPrimitive must return a primitive value."); } return ("string" === e ? String : Number)(t); }
function _slicedToArray(r, e) { return _iterableToArrayLimit(r, e) || _unsupportedIterableToArray(r, e) || _nonIterableRest(); }
function _nonIterableRest() { throw new TypeError("Invalid attempt to destructure non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function _unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return _arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? _arrayLikeToArray(r, a) : void 0; } }
function _arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
function _iterableToArrayLimit(r, t) { var e = null == r ? null : "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (Array.isArray(r) && (null == e || e === ("undefined" != typeof Symbol && [][Symbol.iterator]) || e === []["@@iterator"])) return r; if (null != e) { var l, n, i, a, u = [], o = !0, f = !1; try { if (i = (e = e.call(r)).next, 0 === t) { if (Object(e) !== e) return; o = !1; } else for (; !(o = (l = i.call(e)).done) && (u.push(l.value), u.length !== t); o = !0); } catch (r) { f = !0, n = r; } finally { try { if (!o && null != e["return"] && (a = e["return"](), Object(a) !== a)) return; } finally { if (f) throw n; } } return u; } }
/**
 * Slider Settings editor: tabs, fields, the hidden payload field and the result of the last save.
 */





/**
 * Inline error messages by path. Errors inside a repeater that was not saved are shown on the repeater itself,
 * because their row positions refer to the rejected submission, not to the rows shown now.
 *
 * @param data   Bootstrap.
 * @param record Result record.
 */
function inlineErrors(data, record) {
  var errors = {};
  (record ? record.errors : []).forEach(function (error) {
    var root = String((0,_model__WEBPACK_IMPORTED_MODULE_3__.splitPath)(error.field)[0] || '');
    var schema = data.schema[root];
    if (!schema) {
      return;
    }
    var key = schema.type === 'complex' && !record.saved_fields.includes(root) ? root : error.field;
    (errors[key] = errors[key] || []).push((0,_messages__WEBPACK_IMPORTED_MODULE_2__.errorMessage)(error.code));
  });
  return errors;
}
/**
 * Readable name of an error path, e.g. "Add Slider Items › Slide 2 › Add more content › Layer 1 › Animation delay".
 *
 * @param tabs Tabs.
 * @param path Error path.
 */
function describePath(tabs, path) {
  var items = tabs.reduce(function (all, tab) {
    return all.concat(tab.fields);
  }, []);
  var current;
  var parts = [];
  (0,_model__WEBPACK_IMPORTED_MODULE_3__.splitPath)(path).forEach(function (segment) {
    if (typeof segment === 'number') {
      parts.push((0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.sprintf)('%s %d', current && current.rowLabel || (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Row', 'wc-basic-slider'), segment + 1));
      items = current && current.children || [];
      return;
    }
    current = items.find(function (item) {
      return item.name === segment;
    });
    parts.push(current && current.label ? current.label : segment);
  });
  return parts.join(' › ');
}
/** Status messages. */
function statusText(status) {
  switch (status) {
    case 'success':
      return {
        title: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Slider settings saved.', 'wc-basic-slider'),
        detail: '',
        tone: 'success'
      };
    case 'saved_with_errors':
      return {
        title: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Slider settings were partly saved.', 'wc-basic-slider'),
        detail: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('The settings below were not saved; their previous values were kept.', 'wc-basic-slider'),
        tone: 'warning'
      };
    case 'rejected':
      return {
        title: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Slider settings were not saved.', 'wc-basic-slider'),
        detail: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Nothing in the slider settings was changed.', 'wc-basic-slider'),
        tone: 'error'
      };
    case 'persistence_failed':
      return {
        title: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Saving slider settings failed part-way.', 'wc-basic-slider'),
        detail: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Some changes may have been saved and others not. Reload the editor and review the settings before saving again.', 'wc-basic-slider'),
        tone: 'error'
      };
    case 'incomplete':
      return {
        title: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('The last save did not complete.', 'wc-basic-slider'),
        detail: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('It is unknown which slider settings were saved. Reload the editor and review the settings before saving again.', 'wc-basic-slider'),
        tone: 'error'
      };
    default:
      return {
        title: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('The result of the last save is unknown.', 'wc-basic-slider'),
        detail: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('It may already have been shown or may have expired. The settings below are what is currently stored.', 'wc-basic-slider'),
        tone: 'warning'
      };
  }
}
/**
 * Result notice.
 *
 * @param props         Props.
 * @param props.data    Bootstrap.
 * @param props.blocked Whether editing is blocked until reload.
 */
function ResultNotice(_ref) {
  var data = _ref.data,
    blocked = _ref.blocked;
  var _data$result = data.result,
    requested = _data$result.requested,
    record = _data$result.record;
  if (!requested && !record) {
    return null;
  }
  var text = statusText(record ? record.status : 'unknown');
  var isError = text.tone !== 'success';
  return (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("div", {
    className: "notice notice-".concat(text.tone, " inline bsfw-result bsfw-result--").concat(record ? record.status : 'unknown'),
    role: isError ? 'alert' : 'status',
    tabIndex: -1
  }, (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("p", null, (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("strong", null, text.title), " ", text.detail), record && record.errors.length ? (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("ul", {
    className: "bsfw-result__errors"
  }, record.errors.map(function (error, i) {
    return (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("li", {
      key: i
    }, error.field ? (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("strong", null, describePath(data.tabs, error.field), ": ") : null, (0,_messages__WEBPACK_IMPORTED_MODULE_2__.errorMessage)(error.code));
  })) : null, isError ? (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("p", {
    className: "description"
  }, (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('The “Post updated” message above refers to the post itself, not to these settings.', 'wc-basic-slider')) : null, blocked ? (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("p", null, (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("button", {
    type: "button",
    className: "button button-primary",
    onClick: function onClick() {
      return window.location.reload();
    }
  }, (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Reload editor', 'wc-basic-slider'))) : null);
}
/**
 * Fields of a tab, with headings and display conditions.
 *
 * @param props          Props.
 * @param props.items    Layout items.
 * @param props.data     Bootstrap.
 * @param props.fields   Current values.
 * @param props.ctx      Context.
 * @param props.onChange Change handler.
 */
function TabFields(_ref2) {
  var items = _ref2.items,
    data = _ref2.data,
    fields = _ref2.fields,
    ctx = _ref2.ctx,
    _onChange = _ref2.onChange;
  return (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)(_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.Fragment, null, items.map(function (item, i) {
    if (!(0,_Control__WEBPACK_IMPORTED_MODULE_4__.visible)(item.showIf, fields)) {
      return null;
    }
    if (item.heading) {
      return (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("h3", {
        key: "h".concat(i),
        className: "bsfw-heading"
      }, item.heading);
    }
    var name = item.name;
    return (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)(_Control__WEBPACK_IMPORTED_MODULE_4__.FieldControl, {
      key: name,
      item: item,
      schema: data.schema[name],
      value: fields[name],
      path: name,
      ctx: ctx,
      onChange: function onChange(value) {
        return _onChange(name, value);
      }
    });
  }));
}
/**
 * The editor.
 *
 * @param props      Props.
 * @param props.data Bootstrap from PHP.
 */
function App(_ref3) {
  var data = _ref3.data;
  var original = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useMemo)(function () {
    return (0,_model__WEBPACK_IMPORTED_MODULE_3__.fieldsFromServer)(data.schema, data.state);
  }, [data]);
  var _useState = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(function () {
      return (0,_model__WEBPACK_IMPORTED_MODULE_3__.fieldsFromServer)(data.schema, data.state);
    }),
    _useState2 = _slicedToArray(_useState, 2),
    fields = _useState2[0],
    setFields = _useState2[1];
  var _useState3 = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(data.images),
    _useState4 = _slicedToArray(_useState3, 2),
    images = _useState4[0],
    setImages = _useState4[1];
  var _useState5 = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(data.tabs[0].id),
    _useState6 = _slicedToArray(_useState5, 2),
    tab = _useState6[0],
    setTab = _useState6[1];
  var tabRefs = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useRef)({});
  var record = data.result.record;
  var blocked = !!record && (record.status === 'persistence_failed' || record.status === 'incomplete');
  var errors = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useMemo)(function () {
    return inlineErrors(data, record);
  }, [data, record]);
  var payload = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useMemo)(function () {
    return (0,_model__WEBPACK_IMPORTED_MODULE_3__.buildPayload)(data.schema, original, fields, data.state.fingerprints, data.version);
  }, [data, original, fields]);
  // The result is read once; drop its request ID so a reload does not ask for it again.
  (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useEffect)(function () {
    var url = new URL(window.location.href);
    if (url.searchParams.has('bsfw_save')) {
      url.searchParams["delete"]('bsfw_save');
      window.history.replaceState(window.history.state, '', url.toString());
    }
  }, []);
  // After a persistence failure or an interrupted save, nothing may be submitted until the editor is reloaded.
  (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useEffect)(function () {
    if (!blocked) {
      return undefined;
    }
    var stop = function stop(event) {
      if (event.target instanceof HTMLFormElement && event.target.id === 'post') {
        event.preventDefault();
        event.stopPropagation();
        var notice = document.querySelector('.bsfw-result');
        if (notice) {
          notice.focus();
        }
      }
    };
    document.addEventListener('submit', stop, true);
    return function () {
      return document.removeEventListener('submit', stop, true);
    };
  }, [blocked]);
  var ctx = {
    errors: errors,
    images: images,
    blocked: blocked,
    rememberImage: function rememberImage(id, info) {
      return setImages(function (all) {
        return Object.assign(Object.assign({}, all), _defineProperty({}, id, info));
      });
    }
  };
  var tabErrors = function tabErrors(items) {
    return Object.keys(errors).filter(function (path) {
      return items.some(function (item) {
        return item.name === String((0,_model__WEBPACK_IMPORTED_MODULE_3__.splitPath)(path)[0]);
      });
    }).length;
  };
  var onTabKey = function onTabKey(event, index) {
    var step = {
      ArrowRight: 1,
      ArrowDown: 1,
      ArrowLeft: -1,
      ArrowUp: -1
    }[event.key];
    var target = step ? data.tabs[(index + step + data.tabs.length) % data.tabs.length] : event.key === 'Home' ? data.tabs[0] : event.key === 'End' ? data.tabs[data.tabs.length - 1] : null;
    if (target) {
      event.preventDefault();
      setTab(target.id);
      var button = tabRefs.current[target.id];
      if (button) {
        button.focus();
      }
    }
  };
  return (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("div", {
    className: "bsfw-editor__inner"
  }, (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)(ResultNotice, {
    data: data,
    blocked: blocked
  }), (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("div", {
    className: "bsfw-tabs",
    role: "tablist",
    "aria-label": (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Slider settings', 'wc-basic-slider')
  }, data.tabs.map(function (item, index) {
    var count = tabErrors(item.fields);
    return (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("button", {
      key: item.id,
      ref: function ref(el) {
        tabRefs.current[item.id] = el;
      },
      type: "button",
      role: "tab",
      id: "bsfw-tab-".concat(item.id),
      "aria-selected": tab === item.id,
      "aria-controls": "bsfw-panel-".concat(item.id),
      tabIndex: tab === item.id ? 0 : -1,
      className: "bsfw-tab".concat(tab === item.id ? ' is-active' : ''),
      onClick: function onClick() {
        return setTab(item.id);
      },
      onKeyDown: function onKeyDown(event) {
        return onTabKey(event, index);
      }
    }, item.label, count ? (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("span", {
      className: "bsfw-tab__errors"
    }, " (", (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.sprintf)((0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__._n)('%d error', '%d errors', count, 'wc-basic-slider'), count), ")") : null);
  })), (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("fieldset", {
    className: "bsfw-panels",
    disabled: blocked
  }, data.tabs.map(function (item) {
    return (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("div", {
      key: item.id,
      role: "tabpanel",
      id: "bsfw-panel-".concat(item.id),
      "aria-labelledby": "bsfw-tab-".concat(item.id),
      hidden: tab !== item.id,
      className: "bsfw-panel"
    }, (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)(TabFields, {
      items: item.fields,
      data: data,
      fields: fields,
      ctx: ctx,
      onChange: function onChange(name, value) {
        return setFields(function (all) {
          return Object.assign(Object.assign({}, all), _defineProperty({}, name, value));
        });
      }
    }));
  })), blocked ? null : (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("input", {
    type: "hidden",
    name: data.payloadName,
    value: JSON.stringify(payload)
  }));
}

/***/ },

/***/ "./src/scripts/slider-editor/components/Control.tsx"
/*!**********************************************************!*\
  !*** ./src/scripts/slider-editor/components/Control.tsx ***!
  \**********************************************************/
(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

__webpack_require__.r(__webpack_exports__);
/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   FieldControl: () => (/* binding */ FieldControl),
/* harmony export */   visible: () => (/* binding */ visible)
/* harmony export */ });
/* harmony import */ var _wordpress_element__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! @wordpress/element */ "@wordpress/element");
/* harmony import */ var _wordpress_element__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_wordpress_element__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__(/*! @wordpress/i18n */ "@wordpress/i18n");
/* harmony import */ var _wordpress_i18n__WEBPACK_IMPORTED_MODULE_1___default = /*#__PURE__*/__webpack_require__.n(_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__);
/* harmony import */ var _context__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__(/*! ../context */ "./src/scripts/slider-editor/context.ts");
/* harmony import */ var _model__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__(/*! ../model */ "./src/scripts/slider-editor/model.ts");
/* harmony import */ var _ImageField__WEBPACK_IMPORTED_MODULE_4__ = __webpack_require__(/*! ./ImageField */ "./src/scripts/slider-editor/components/ImageField.tsx");
function _typeof(o) { "@babel/helpers - typeof"; return _typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (o) { return typeof o; } : function (o) { return o && "function" == typeof Symbol && o.constructor === Symbol && o !== Symbol.prototype ? "symbol" : typeof o; }, _typeof(o); }
function _toConsumableArray(r) { var a = _iterableToArray(r); return a === r ? _arrayLikeToArray(r) : a || _unsupportedIterableToArray(r) || _nonIterableSpread(); }
function _nonIterableSpread() { throw new TypeError("Invalid attempt to spread non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function _unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return _arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? _arrayLikeToArray(r, a) : void 0; } }
function _iterableToArray(r) { var e = "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (Array.isArray(r) && (null == e || e === ("undefined" != typeof Symbol && [][Symbol.iterator]) || e === []["@@iterator"])) return r; if (null != e) { for (var t, o = [], a = e.call(r); !(t = a.next()).done;) o.push(t.value); return o; } }
function _arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
function _defineProperty(e, r, t) { return (r = _toPropertyKey(r)) in e ? Object.defineProperty(e, r, { value: t, enumerable: !0, configurable: !0, writable: !0 }) : e[r] = t, e; }
function _toPropertyKey(t) { var i = _toPrimitive(t, "string"); return "symbol" == _typeof(i) ? i : i + ""; }
function _toPrimitive(t, e) { if ("object" != _typeof(t) || !t) return t; var r; if ("undefined" != typeof Symbol && void 0 !== (r = t[Symbol.toPrimitive])) { var i = r.call(t, e || "default"); if ("object" != _typeof(i)) return i; throw new TypeError("@@toPrimitive must return a primitive value."); } return ("string" === e ? String : Number)(t); }
/**
 * Field controls and repeaters, rendered from the layout and the schema.
 */





/**
 * Whether a display condition passes against sibling values.
 *
 * @param showIf   Condition.
 * @param siblings Values of the same level.
 */
function visible(showIf, siblings) {
  if (!showIf) {
    return true;
  }
  var equal = siblings[showIf.field] === showIf.value;
  return showIf.compare === '!=' ? !equal : equal;
}
/**
 * Messages shown under a control: help, format hint, saved errors.
 *
 * @param props Props.
 * @param props.id     Control id.
 * @param props.help   Help text.
 * @param props.hint   Format warning.
 * @param props.errors Error messages.
 */
function Notes(_ref) {
  var id = _ref.id,
    help = _ref.help,
    hint = _ref.hint,
    errors = _ref.errors;
  return (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)(_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.Fragment, null, help ? (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("p", {
    className: "description",
    id: "".concat(id, "-help")
  }, help) : null, hint ? (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("p", {
    className: "bsfw-warning",
    id: "".concat(id, "-hint")
  }, (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("span", {
    "aria-hidden": "true"
  }, "\u26A0 "), hint) : null, errors.length ? (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("div", {
    className: "bsfw-error",
    id: "".concat(id, "-error")
  }, errors.map(function (message, i) {
    return (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("p", {
      key: i
    }, (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("strong", null, (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Error:', 'wc-basic-slider')), " ", message);
  })) : null);
}
/**
 * One field.
 *
 * @param props Props.
 */
function FieldControl(props) {
  var item = props.item,
    schema = props.schema,
    value = props.value,
    path = props.path,
    ctx = props.ctx,
    _onChange = props.onChange;
  var id = (0,_context__WEBPACK_IMPORTED_MODULE_2__.controlId)(path);
  var errors = ctx.errors[path] || [];
  var hint = (0,_model__WEBPACK_IMPORTED_MODULE_3__.formatMismatch)(schema, value) ? (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('This format will be rejected when saving; the saved value would be kept.', 'wc-basic-slider') : '';
  var describedBy = [item.help ? "".concat(id, "-help") : '', hint ? "".concat(id, "-hint") : '', errors.length ? "".concat(id, "-error") : ''].filter(Boolean).join(' ');
  var invalid = errors.length > 0 || !!hint;
  var label = item.label || item.name || '';
  if (schema.type === 'complex') {
    return (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)(Repeater, Object.assign({}, props, {
      rows: value
    }));
  }
  if (schema.type === 'checkbox') {
    return (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("div", {
      className: "bsfw-field bsfw-field--checkbox".concat(errors.length ? ' has-error' : '')
    }, (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("label", {
      htmlFor: id
    }, (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("input", {
      id: id,
      type: "checkbox",
      checked: value === true,
      onChange: function onChange(e) {
        return _onChange(e.target.checked);
      },
      "aria-describedby": describedBy || undefined,
      "aria-invalid": invalid || undefined
    }), ' ', label), (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)(Notes, {
      id: id,
      help: item.help,
      errors: errors
    }));
  }
  if (schema.type === 'select' && item.optionImages) {
    return (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("fieldset", {
      className: "bsfw-field bsfw-field--choices".concat(errors.length ? ' has-error' : ''),
      "aria-describedby": describedBy || undefined
    }, (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("legend", {
      className: "bsfw-label"
    }, label), (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("div", {
      className: "bsfw-choices"
    }, (schema.options || []).map(function (option) {
      return (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("label", {
        key: option.value,
        className: "bsfw-choice".concat(value === option.value ? ' is-selected' : '')
      }, (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("input", {
        type: "radio",
        name: id,
        value: option.value,
        checked: value === option.value,
        onChange: function onChange() {
          return _onChange(option.value);
        }
      }), (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("img", {
        src: item.optionImages && item.optionImages[option.value],
        alt: ""
      }), (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("span", null, option.label));
    })), (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)(Notes, {
      id: id,
      help: item.help,
      errors: errors
    }));
  }
  var control;
  if (schema.type === 'select') {
    var options = schema.options || [];
    var unavailable = value !== '' && !options.some(function (option) {
      return option.value === value;
    });
    control = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)(_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.Fragment, null, (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("select", {
      id: id,
      value: value,
      onChange: function onChange(e) {
        return _onChange(e.target.value);
      },
      "aria-describedby": [describedBy, unavailable ? "".concat(id, "-unavailable") : ''].filter(Boolean).join(' ') || undefined,
      "aria-invalid": invalid || undefined
    }, unavailable ? (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("option", {
      value: value
    }, (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.sprintf)((0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('%s (unavailable)', 'wc-basic-slider'), value)) : null, options.map(function (option) {
      return (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("option", {
        key: option.value,
        value: option.value
      }, option.label);
    })), unavailable ? (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("p", {
      className: "bsfw-warning",
      id: "".concat(id, "-unavailable")
    }, (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("span", {
      "aria-hidden": "true"
    }, "\u26A0 "), (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('This category is currently unavailable (deleted or without products). It is kept until you choose another one.', 'wc-basic-slider')) : null);
  } else if (schema.type === 'image') {
    control = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)(_ImageField__WEBPACK_IMPORTED_MODULE_4__.ImageField, {
      id: id,
      label: label,
      value: value,
      describedBy: describedBy,
      ctx: ctx,
      onChange: _onChange
    });
  } else if (schema.type === 'textarea') {
    control = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("textarea", {
      id: id,
      className: "large-text",
      rows: 3,
      value: value,
      onChange: function onChange(e) {
        return _onChange(e.target.value);
      },
      "aria-describedby": describedBy || undefined,
      "aria-invalid": invalid || undefined
    });
  } else {
    control = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("input", {
      id: id,
      type: "text",
      className: "regular-text",
      value: value,
      onChange: function onChange(e) {
        return _onChange(e.target.value);
      },
      "aria-describedby": describedBy || undefined,
      "aria-invalid": invalid || undefined
    });
  }
  return (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("div", {
    className: "bsfw-field".concat(errors.length ? ' has-error' : '')
  }, schema.type === 'image' ? (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("span", {
    className: "bsfw-label",
    id: "".concat(id, "-label")
  }, label) : (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("label", {
    className: "bsfw-label",
    htmlFor: id
  }, label), control, (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)(Notes, {
    id: id,
    help: item.help,
    hint: hint,
    errors: errors
  }));
}
/**
 * A repeater: add, edit, reorder, duplicate (as a new row) and remove rows; nested rows can move to another parent.
 *
 * @param props Props.
 */
function Repeater(_ref2) {
  var item = _ref2.item,
    schema = _ref2.schema,
    rows = _ref2.rows,
    path = _ref2.path,
    ctx = _ref2.ctx,
    onChange = _ref2.onChange,
    moveTargets = _ref2.moveTargets,
    onMoveTo = _ref2.onMoveTo;
  var rowLabel = item.rowLabel || (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Row', 'wc-basic-slider');
  var children = item.children || [];
  var errors = ctx.errors[path] || [];
  var id = (0,_context__WEBPACK_IMPORTED_MODULE_2__.controlId)(path);
  return (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("fieldset", {
    className: "bsfw-repeater".concat(errors.length ? ' has-error' : ''),
    id: id,
    "aria-describedby": errors.length ? "".concat(id, "-error") : undefined
  }, (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("legend", {
    className: "bsfw-label"
  }, item.label), (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)(Notes, {
    id: id,
    errors: errors
  }), rows.length === 0 ? (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("p", {
    className: "bsfw-repeater__empty"
  }, (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('No items yet.', 'wc-basic-slider')) : null, (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("ol", {
    className: "bsfw-repeater__rows"
  }, rows.map(function (row, index) {
    var title = (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.sprintf)('%s %d', rowLabel, index + 1);
    var rowPath = "".concat(path, ".").concat(index);
    var update = function update(child, value) {
      return onChange((0,_model__WEBPACK_IMPORTED_MODULE_3__.replaceRow)(rows, Object.assign(Object.assign({}, row), {
        values: Object.assign(Object.assign({}, row.values), _defineProperty({}, child, value))
      })));
    };
    var nestedTargets = rows.filter(function (other) {
      return other.key !== row.key;
    }).map(function (other) {
      return {
        key: other.key,
        label: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.sprintf)('%s %d', rowLabel, rows.indexOf(other) + 1)
      };
    });
    return (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("li", {
      key: row.key,
      className: "bsfw-row",
      "aria-label": title
    }, (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("div", {
      className: "bsfw-row__header"
    }, (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("strong", {
      className: "bsfw-row__title"
    }, title), (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("span", {
      className: "bsfw-row__badge"
    }, row.source === null ? (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('new', 'wc-basic-slider') : ''), (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("span", {
      className: "bsfw-row__actions"
    }, (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("button", {
      type: "button",
      className: "button button-small",
      onClick: function onClick() {
        return onChange((0,_model__WEBPACK_IMPORTED_MODULE_3__.moveRow)(rows, row.key, -1));
      },
      disabled: ctx.blocked || index === 0,
      "aria-label": (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.sprintf)((0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Move %s up', 'wc-basic-slider'), title)
    }, "\u2191"), (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("button", {
      type: "button",
      className: "button button-small",
      onClick: function onClick() {
        return onChange((0,_model__WEBPACK_IMPORTED_MODULE_3__.moveRow)(rows, row.key, 1));
      },
      disabled: ctx.blocked || index === rows.length - 1,
      "aria-label": (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.sprintf)((0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Move %s down', 'wc-basic-slider'), title)
    }, "\u2193"), (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("button", {
      type: "button",
      className: "button button-small",
      onClick: function onClick() {
        return onChange((0,_model__WEBPACK_IMPORTED_MODULE_3__.duplicateRow)(rows, row.key));
      },
      disabled: ctx.blocked
    }, (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Duplicate', 'wc-basic-slider')), moveTargets && onMoveTo && moveTargets.length ? (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("select", {
      className: "bsfw-row__move",
      value: "",
      disabled: ctx.blocked,
      "aria-label": (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.sprintf)((0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Move %s to', 'wc-basic-slider'), title),
      onChange: function onChange(e) {
        return e.target.value && onMoveTo(row.key, e.target.value);
      }
    }, (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("option", {
      value: ""
    }, (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Move to…', 'wc-basic-slider')), moveTargets.map(function (target) {
      return (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("option", {
        key: target.key,
        value: target.key
      }, target.label);
    })) : null, (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("button", {
      type: "button",
      className: "button button-small button-link-delete",
      onClick: function onClick() {
        return onChange((0,_model__WEBPACK_IMPORTED_MODULE_3__.removeRow)(rows, row.key));
      },
      disabled: ctx.blocked
    }, (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.sprintf)((0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Remove %s', 'wc-basic-slider'), title)))), (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("div", {
      className: "bsfw-row__body"
    }, children.map(function (child) {
      var name = child.name;
      var childSchema = (schema.fields || {})[name];
      if (!childSchema || !visible(child.showIf, row.values)) {
        return null;
      }
      return (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)(FieldControl, {
        key: name,
        item: child,
        schema: childSchema,
        value: row.values[name],
        path: "".concat(rowPath, ".").concat(name),
        ctx: ctx,
        onChange: function onChange(value) {
          return update(name, value);
        },
        moveTargets: childSchema.type === 'complex' ? nestedTargets : undefined,
        onMoveTo: childSchema.type === 'complex' ? function (nestedKey, toKey) {
          return onChange((0,_model__WEBPACK_IMPORTED_MODULE_3__.moveToParent)(rows, name, row.key, nestedKey, toKey));
        } : undefined
      });
    })));
  })), (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("button", {
    type: "button",
    className: "button",
    onClick: function onClick() {
      return onChange([].concat(_toConsumableArray(rows), [(0,_model__WEBPACK_IMPORTED_MODULE_3__.newRow)(schema)]));
    },
    disabled: ctx.blocked
  }, (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.sprintf)((0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Add %s', 'wc-basic-slider'), rowLabel)));
}

/***/ },

/***/ "./src/scripts/slider-editor/components/ImageField.tsx"
/*!*************************************************************!*\
  !*** ./src/scripts/slider-editor/components/ImageField.tsx ***!
  \*************************************************************/
(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

__webpack_require__.r(__webpack_exports__);
/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   ImageField: () => (/* binding */ ImageField)
/* harmony export */ });
/* harmony import */ var _wordpress_element__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! @wordpress/element */ "@wordpress/element");
/* harmony import */ var _wordpress_element__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_wordpress_element__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__(/*! @wordpress/i18n */ "@wordpress/i18n");
/* harmony import */ var _wordpress_i18n__WEBPACK_IMPORTED_MODULE_1___default = /*#__PURE__*/__webpack_require__.n(_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__);
/**
 * Image picker using the WordPress media library; previews come from PHP or from the media modal selection.
 */


/**
 * Image field: select, replace or remove (removal only unlinks; the attachment is never deleted).
 *
 * @param props Props.
 */
function ImageField(_ref) {
  var id = _ref.id,
    label = _ref.label,
    value = _ref.value,
    describedBy = _ref.describedBy,
    ctx = _ref.ctx,
    onChange = _ref.onChange;
  var info = value ? ctx.images[value] : undefined;
  var open = function open() {
    var media = window.wp && window.wp.media;
    if (!media) {
      return;
    }
    var frame = media({
      title: label,
      library: {
        type: 'image'
      },
      button: {
        text: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Use this image', 'wc-basic-slider')
      },
      multiple: false
    });
    frame.on('select', function () {
      var attachment = frame.state().get('selection').first().toJSON();
      var sizes = attachment.sizes || {};
      var url = (sizes.medium || sizes.thumbnail || {
        url: attachment.url
      }).url;
      ctx.rememberImage(String(attachment.id), {
        status: 'ok',
        url: url,
        alt: attachment.alt || '',
        title: attachment.title || ''
      });
      onChange(String(attachment.id));
    });
    frame.open();
  };
  var preview = null;
  if (value && info && info.status === 'ok') {
    preview = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("img", {
      className: "bsfw-image__preview",
      src: info.url,
      alt: info.alt || info.title || ''
    });
  } else if (value && info && info.status === 'restricted') {
    preview = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("p", {
      className: "bsfw-image__note"
    }, (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.sprintf)((0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Image #%s (you cannot preview this image).', 'wc-basic-slider'), value));
  } else if (value) {
    preview = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("p", {
      className: "bsfw-image__note bsfw-warning"
    }, (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("span", {
      className: "bsfw-warning__icon",
      "aria-hidden": "true"
    }, "\u26A0 "), (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.sprintf)((0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Image #%s no longer exists. It is kept until you remove or replace it.', 'wc-basic-slider'), value));
  }
  return (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("div", {
    className: "bsfw-image",
    id: id,
    role: "group",
    "aria-labelledby": "".concat(id, "-label"),
    "aria-describedby": describedBy || undefined
  }, preview, (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("div", {
    className: "bsfw-image__actions"
  }, window.wp && window.wp.media ? (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("button", {
    type: "button",
    className: "button",
    onClick: open,
    disabled: ctx.blocked
  }, value ? (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Replace image', 'wc-basic-slider') : (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Select image', 'wc-basic-slider')) : (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("span", null, (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('The media library is not available.', 'wc-basic-slider')), value ? (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)(_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.Fragment, null, ' ', (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)("button", {
    type: "button",
    className: "button button-link-delete",
    onClick: function onClick() {
      return onChange('');
    },
    disabled: ctx.blocked
  }, (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Remove image', 'wc-basic-slider'))) : null));
}

/***/ },

/***/ "./src/scripts/slider-editor/context.ts"
/*!**********************************************!*\
  !*** ./src/scripts/slider-editor/context.ts ***!
  \**********************************************/
(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

__webpack_require__.r(__webpack_exports__);
/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   controlId: () => (/* binding */ controlId)
/* harmony export */ });
/**
 * DOM id for a field path.
 *
 * @param path Field path.
 */
function controlId(path) {
  return "bsfw-f-".concat(path.replace(/[^a-zA-Z0-9_-]/g, '-'));
}

/***/ },

/***/ "./src/scripts/slider-editor/messages.ts"
/*!***********************************************!*\
  !*** ./src/scripts/slider-editor/messages.ts ***!
  \***********************************************/
(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

__webpack_require__.r(__webpack_exports__);
/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   errorMessage: () => (/* binding */ errorMessage)
/* harmony export */ });
/* harmony import */ var _wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! @wordpress/i18n */ "@wordpress/i18n");
/* harmony import */ var _wordpress_i18n__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__);
/**
 * Human-readable messages for save statuses and error codes.
 */

/**
 * Message for an error code reported by the save handler.
 *
 * @param code Error code.
 */
function errorMessage(code) {
  var messages = {
    unknown_field: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('This field is not recognised and was ignored.', 'wc-basic-slider'),
    invalid_type: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('The value has an invalid type. The saved value was kept.', 'wc-basic-slider'),
    invalid_value: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('The value is not allowed. The saved value was kept.', 'wc-basic-slider'),
    invalid_option: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('Choose one of the listed options. The saved value was kept.', 'wc-basic-slider'),
    invalid_format: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('The format is not valid. The saved value was kept.', 'wc-basic-slider'),
    invalid_encoding: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('The text contains invalid characters. The saved value was kept.', 'wc-basic-slider'),
    invalid_attachment: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('The selected file is not an existing image. The saved image was kept.', 'wc-basic-slider'),
    forbidden_attachment: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('You are not allowed to use this image. The saved image was kept.', 'wc-basic-slider'),
    invalid_row: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('A row could not be read. This list was not saved.', 'wc-basic-slider'),
    invalid_source: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('A row refers to an item that no longer exists. This list was not saved.', 'wc-basic-slider'),
    duplicate_source: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('The same saved row was submitted twice. This list was not saved.', 'wc-basic-slider'),
    missing_fingerprint: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('The list could not be verified. This list was not saved.', 'wc-basic-slider'),
    invalid_fingerprint: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('The list could not be verified. This list was not saved.', 'wc-basic-slider'),
    stale_fingerprint: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('This list was changed elsewhere (another tab or user) after you opened it. Your changes to it were not saved; the current version is shown.', 'wc-basic-slider'),
    unstorable_value: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('This value cannot be stored. The saved value was kept.', 'wc-basic-slider'),
    malformed_fields: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('The submitted settings could not be read.', 'wc-basic-slider'),
    delete_failed: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('Saving failed while removing old values. This field may not be saved.', 'wc-basic-slider'),
    insert_failed: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('Saving failed while writing values. This field may be incomplete.', 'wc-basic-slider'),
    verify_failed: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('The saved values could not be verified. This field may be incomplete.', 'wc-basic-slider'),
    not_written: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('Not saved because an earlier field failed.', 'wc-basic-slider'),
    carbon_fields_conflict: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('The settings were submitted twice by two editors. Nothing was saved.', 'wc-basic-slider'),
    invalid_post: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('The slider could not be found. Nothing was saved.', 'wc-basic-slider'),
    autosave: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('Autosaves do not save slider settings.', 'wc-basic-slider'),
    revision: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('Revisions do not save slider settings.', 'wc-basic-slider'),
    invalid_post_type: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('This is not a slider. Nothing was saved.', 'wc-basic-slider'),
    post_id_mismatch: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('The form belongs to another slider. Nothing was saved.', 'wc-basic-slider'),
    invalid_nonce: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('Your session expired. Nothing was saved.', 'wc-basic-slider'),
    forbidden: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('You are not allowed to edit this slider. Nothing was saved.', 'wc-basic-slider'),
    malformed_payload: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('The submitted settings could not be read. Nothing was saved.', 'wc-basic-slider'),
    unsupported_version: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('The editor is out of date. Reload the page. Nothing was saved.', 'wc-basic-slider')
  };
  return messages[code] || (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_0__.__)('The value could not be saved.', 'wc-basic-slider');
}

/***/ },

/***/ "./src/scripts/slider-editor/model.ts"
/*!********************************************!*\
  !*** ./src/scripts/slider-editor/model.ts ***!
  \********************************************/
(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

__webpack_require__.r(__webpack_exports__);
/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   FINGERPRINTS_KEY: () => (/* binding */ FINGERPRINTS_KEY),
/* harmony export */   SOURCE_KEY: () => (/* binding */ SOURCE_KEY),
/* harmony export */   buildPayload: () => (/* binding */ buildPayload),
/* harmony export */   cloneAsNew: () => (/* binding */ cloneAsNew),
/* harmony export */   duplicateRow: () => (/* binding */ duplicateRow),
/* harmony export */   emptyValue: () => (/* binding */ emptyValue),
/* harmony export */   fieldsFromServer: () => (/* binding */ fieldsFromServer),
/* harmony export */   formatMismatch: () => (/* binding */ formatMismatch),
/* harmony export */   fromServer: () => (/* binding */ fromServer),
/* harmony export */   listUnchanged: () => (/* binding */ listUnchanged),
/* harmony export */   moveRow: () => (/* binding */ moveRow),
/* harmony export */   moveToParent: () => (/* binding */ moveToParent),
/* harmony export */   newKey: () => (/* binding */ newKey),
/* harmony export */   newRow: () => (/* binding */ newRow),
/* harmony export */   removeRow: () => (/* binding */ removeRow),
/* harmony export */   replaceRow: () => (/* binding */ replaceRow),
/* harmony export */   serializeList: () => (/* binding */ serializeList),
/* harmony export */   splitPath: () => (/* binding */ splitPath)
/* harmony export */ });
function _toConsumableArray(r) { var a = _iterableToArray(r); return a === r ? _arrayLikeToArray(r) : a || _unsupportedIterableToArray(r) || _nonIterableSpread(); }
function _nonIterableSpread() { throw new TypeError("Invalid attempt to spread non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function _iterableToArray(r) { var e = "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (Array.isArray(r) && (null == e || e === ("undefined" != typeof Symbol && [][Symbol.iterator]) || e === []["@@iterator"])) return r; if (null != e) { for (var t, o = [], a = e.call(r); !(t = a.next()).done;) o.push(t.value); return o; } }
function _defineProperty(e, r, t) { return (r = _toPropertyKey(r)) in e ? Object.defineProperty(e, r, { value: t, enumerable: !0, configurable: !0, writable: !0 }) : e[r] = t, e; }
function _toPropertyKey(t) { var i = _toPrimitive(t, "string"); return "symbol" == _typeof(i) ? i : i + ""; }
function _toPrimitive(t, e) { if ("object" != _typeof(t) || !t) return t; var r; if ("undefined" != typeof Symbol && void 0 !== (r = t[Symbol.toPrimitive])) { var i = r.call(t, e || "default"); if ("object" != _typeof(i)) return i; throw new TypeError("@@toPrimitive must return a primitive value."); } return ("string" === e ? String : Number)(t); }
function _slicedToArray(r, e) { return _iterableToArrayLimit(r, e) || _unsupportedIterableToArray(r, e) || _nonIterableRest(); }
function _nonIterableRest() { throw new TypeError("Invalid attempt to destructure non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function _unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return _arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? _arrayLikeToArray(r, a) : void 0; } }
function _arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
function _iterableToArrayLimit(r, t) { var e = null == r ? null : "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (Array.isArray(r) && (null == e || e === ("undefined" != typeof Symbol && [][Symbol.iterator]) || e === []["@@iterator"])) return r; if (null != e) { var l, n, i, a, u = [], o = !0, f = !1; try { if (i = (e = e.call(r)).next, 0 === t) { if (Object(e) !== e) return; o = !1; } else for (; !(o = (l = i.call(e)).done) && (u.push(l.value), u.length !== t); o = !0); } catch (r) { f = !0, n = r; } finally { try { if (!o && null != e["return"] && (a = e["return"](), Object(a) !== a)) return; } finally { if (f) throw n; } } return u; } }
function _typeof(o) { "@babel/helpers - typeof"; return _typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (o) { return typeof o; } : function (o) { return o && "function" == typeof Symbol && o.constructor === Symbol && o !== Symbol.prototype ? "symbol" : typeof o; }, _typeof(o); }
/** Payload key of a row's stored index. */
var SOURCE_KEY = '_source';
/** Payload key of a row's nested fingerprints. */
var FINGERPRINTS_KEY = '_fingerprints';
var keySeed = 0;
/**
 * New unique React key for a row.
 */
function newKey() {
  keySeed += 1;
  return "r".concat(keySeed);
}
/**
 * Editor value of a server value.
 *
 * @param schema Field schema.
 * @param raw    Value from form_state().
 */
function fromServer(schema, raw) {
  switch (schema.type) {
    case 'checkbox':
      return raw === true;
    case 'complex':
      return Array.isArray(raw) ? raw.map(function (row) {
        return rowFromServer(schema, row);
      }) : [];
    default:
      return raw === null || raw === undefined ? '' : String(raw);
  }
}
/**
 * Editor row of a server row (keeps its `_source` and `_fingerprints` exactly as given).
 *
 * @param schema Repeater schema.
 * @param raw    Row from form_state().
 */
function rowFromServer(schema, raw) {
  var data = raw && _typeof(raw) === 'object' ? raw : {};
  var values = {};
  Object.entries(schema.fields || {}).forEach(function (_ref) {
    var _ref2 = _slicedToArray(_ref, 2),
      child = _ref2[0],
      def = _ref2[1];
    values[child] = fromServer(def, data[child]);
  });
  var source = data[SOURCE_KEY];
  return {
    key: newKey(),
    source: typeof source === 'number' ? source : null,
    fingerprints: Object.assign({}, data[FINGERPRINTS_KEY] || {}),
    values: values
  };
}
/**
 * Editor fields of the whole form state.
 *
 * @param schema Root schema.
 * @param state  Form state.
 */
function fieldsFromServer(schema, state) {
  var fields = {};
  Object.entries(schema).forEach(function (_ref3) {
    var _ref4 = _slicedToArray(_ref3, 2),
      name = _ref4[0],
      def = _ref4[1];
    fields[name] = fromServer(def, state.fields[name]);
  });
  return fields;
}
/**
 * Value a new row starts with for a child (what the server would store for an omitted child of a new row).
 *
 * @param schema Child schema.
 */
function emptyValue(schema) {
  switch (schema.type) {
    case 'checkbox':
      return false;
    case 'complex':
      return [];
    case 'select':
      return schema.options && schema.options.length ? schema.options[0].value : '';
    default:
      return '';
  }
}
/**
 * New empty row.
 *
 * @param schema Repeater schema.
 */
function newRow(schema) {
  var values = {};
  Object.entries(schema.fields || {}).forEach(function (_ref5) {
    var _ref6 = _slicedToArray(_ref5, 2),
      child = _ref6[0],
      def = _ref6[1];
    values[child] = emptyValue(def);
  });
  return {
    key: newKey(),
    source: null,
    fingerprints: {},
    values: values
  };
}
/**
 * Copy of a row as a NEW row (no source, no fingerprints), nested rows included: used for duplicate and move.
 *
 * @param row Row.
 */
function cloneAsNew(row) {
  var values = {};
  Object.entries(row.values).forEach(function (_ref7) {
    var _ref8 = _slicedToArray(_ref7, 2),
      child = _ref8[0],
      value = _ref8[1];
    values[child] = Array.isArray(value) ? value.map(cloneAsNew) : value;
  });
  return {
    key: newKey(),
    source: null,
    fingerprints: {},
    values: values
  };
}
/**
 * List without a row.
 *
 * @param rows Rows.
 * @param key  Row key.
 */
function removeRow(rows, key) {
  return rows.filter(function (row) {
    return row.key !== key;
  });
}
/**
 * List with a row moved by `delta` positions (clamped); the row keeps its source.
 *
 * @param rows  Rows.
 * @param key   Row key.
 * @param delta Positions (negative = up).
 */
function moveRow(rows, key, delta) {
  var from = rows.findIndex(function (row) {
    return row.key === key;
  });
  var to = Math.max(0, Math.min(rows.length - 1, from + delta));
  if (from < 0 || from === to) {
    return rows;
  }
  var next = rows.slice();
  var _next$splice = next.splice(from, 1),
    _next$splice2 = _slicedToArray(_next$splice, 1),
    row = _next$splice2[0];
  next.splice(to, 0, row);
  return next;
}
/**
 * List with a new copy of a row inserted after it.
 *
 * @param rows Rows.
 * @param key  Row key.
 */
function duplicateRow(rows, key) {
  var index = rows.findIndex(function (row) {
    return row.key === key;
  });
  if (index < 0) {
    return rows;
  }
  var next = rows.slice();
  next.splice(index + 1, 0, cloneAsNew(rows[index]));
  return next;
}
/**
 * List with one row replaced.
 *
 * @param rows Rows.
 * @param row  Updated row (matched by key).
 */
function replaceRow(rows, row) {
  return rows.map(function (item) {
    return item.key === row.key ? row : item;
  });
}
/**
 * Move a nested row to another parent row: removed from its parent and appended to the target as a NEW row
 * with copied values (its stored source and fingerprints belong to the original parent).
 *
 * @param parents     Parent rows.
 * @param child       Nested repeater name.
 * @param fromKey     Key of the current parent.
 * @param rowKey      Key of the nested row.
 * @param toKey       Key of the target parent.
 */
function moveToParent(parents, child, fromKey, rowKey, toKey) {
  var from = parents.find(function (p) {
    return p.key === fromKey;
  });
  var row = from ? from.values[child].find(function (r) {
    return r.key === rowKey;
  }) : undefined;
  if (!from || !row || fromKey === toKey || !parents.some(function (p) {
    return p.key === toKey;
  })) {
    return parents;
  }
  return parents.map(function (parent) {
    if (parent.key === fromKey) {
      return Object.assign(Object.assign({}, parent), {
        values: Object.assign(Object.assign({}, parent.values), _defineProperty({}, child, removeRow(parent.values[child], rowKey)))
      });
    }
    if (parent.key === toKey) {
      return Object.assign(Object.assign({}, parent), {
        values: Object.assign(Object.assign({}, parent.values), _defineProperty({}, child, [].concat(_toConsumableArray(parent.values[child]), [cloneAsNew(row)])))
      });
    }
    return parent;
  });
}
/**
 * Whether two scalar editor values are the same.
 *
 * @param a Value.
 * @param b Value.
 */
function sameScalar(a, b) {
  return a === b;
}
/**
 * Whether a row is unchanged against its original.
 *
 * @param schema   Repeater schema.
 * @param original Original row.
 * @param row      Current row.
 */
function rowUnchanged(schema, original, row) {
  return Object.entries(schema.fields || {}).every(function (_ref9) {
    var _ref0 = _slicedToArray(_ref9, 2),
      child = _ref0[0],
      def = _ref0[1];
    return def.type === 'complex' ? listUnchanged(def, original.values[child], row.values[child]) : sameScalar(original.values[child], row.values[child]);
  });
}
/**
 * Whether a list is unchanged: same stored rows in the same order, nothing edited, nothing added.
 *
 * @param schema   Repeater schema.
 * @param original Original rows.
 * @param rows     Current rows.
 */
function listUnchanged(schema, original, rows) {
  return original.length === rows.length && rows.every(function (row, i) {
    return row.source !== null && row.source === original[i].source && rowUnchanged(schema, original[i], row);
  });
}
/**
 * Payload value of a list.
 *
 * Existing rows send `_source` plus only their changed children (omitted children keep their stored value
 * byte-for-byte); a changed nested list is sent whole with the row's server-provided nested fingerprint.
 * New rows send every child, and their nested rows are new as well.
 *
 * @param schema   Repeater schema.
 * @param rows     Current rows.
 * @param original Original rows (stored order).
 */
function serializeList(schema, rows, original) {
  var bySource = new Map();
  original.forEach(function (row) {
    if (row.source !== null) {
      bySource.set(row.source, row);
    }
  });
  return rows.map(function (row) {
    var base = row.source === null ? undefined : bySource.get(row.source);
    var out = {};
    if (row.source !== null) {
      out[SOURCE_KEY] = row.source;
    }
    Object.entries(schema.fields || {}).forEach(function (_ref1) {
      var _ref10 = _slicedToArray(_ref1, 2),
        child = _ref10[0],
        def = _ref10[1];
      var value = row.values[child];
      if (def.type === 'complex') {
        var before = base ? base.values[child] : [];
        if (base && listUnchanged(def, before, value)) {
          return;
        }
        out[child] = serializeList(def, value, before);
        if (base) {
          out[FINGERPRINTS_KEY] = Object.assign(Object.assign({}, out[FINGERPRINTS_KEY] || {}), _defineProperty({}, child, row.fingerprints[child]));
        }
        return;
      }
      if (!base || !sameScalar(base.values[child], value)) {
        out[child] = value;
      }
    });
    return out;
  });
}
/**
 * The payload: only changed root fields; repeaters whole, with their server fingerprints.
 *
 * @param schema       Root schema.
 * @param original     Fields as loaded.
 * @param current      Current fields.
 * @param fingerprints Root fingerprints from the server.
 * @param version      Payload version.
 */
function buildPayload(schema, original, current, fingerprints, version) {
  var payload = {
    version: version,
    fields: {},
    fingerprints: {}
  };
  Object.entries(schema).forEach(function (_ref11) {
    var _ref12 = _slicedToArray(_ref11, 2),
      name = _ref12[0],
      def = _ref12[1];
    if (def.type === 'complex') {
      var before = original[name];
      var rows = current[name];
      if (!listUnchanged(def, before, rows)) {
        payload.fields[name] = serializeList(def, rows, before);
        payload.fingerprints[name] = fingerprints[name];
      }
    } else if (!sameScalar(original[name], current[name])) {
      payload.fields[name] = current[name];
    }
  });
  return payload;
}
/**
 * Whether a non-empty value fails a field's client-side format hint (the server decides; this only warns).
 *
 * @param schema Field schema.
 * @param value  Value.
 */
function formatMismatch(schema, value) {
  return typeof value === 'string' && value !== '' && !!schema.pattern && !new RegExp(schema.pattern).test(value);
}
/**
 * Error path split into segments: names and 0-based positions, e.g. `slider_item.0.slider_title.1.animation_delay`.
 *
 * @param path Error field path.
 */
function splitPath(path) {
  return path === '' ? [] : path.split('.').map(function (part) {
    return /^\d+$/.test(part) ? Number(part) : part;
  });
}

/***/ },

/***/ "@wordpress/element"
/*!*********************************!*\
  !*** external ["wp","element"] ***!
  \*********************************/
(module) {

module.exports = wp.element;

/***/ },

/***/ "@wordpress/i18n"
/*!******************************!*\
  !*** external ["wp","i18n"] ***!
  \******************************/
(module) {

module.exports = wp.i18n;

/***/ }

/******/ 	});
/************************************************************************/
/******/ 	// The module cache
/******/ 	var __webpack_module_cache__ = {};
/******/ 	
/******/ 	// The require function
/******/ 	function __webpack_require__(moduleId) {
/******/ 		// Check if module is in cache
/******/ 		var cachedModule = __webpack_module_cache__[moduleId];
/******/ 		if (cachedModule !== undefined) {
/******/ 			return cachedModule.exports;
/******/ 		}
/******/ 		// Create a new module (and put it into the cache)
/******/ 		var module = __webpack_module_cache__[moduleId] = {
/******/ 			// no module.id needed
/******/ 			// no module.loaded needed
/******/ 			exports: {}
/******/ 		};
/******/ 	
/******/ 		// Execute the module function
/******/ 		if (!(moduleId in __webpack_modules__)) {
/******/ 			delete __webpack_module_cache__[moduleId];
/******/ 			var e = new Error("Cannot find module '" + moduleId + "'");
/******/ 			e.code = 'MODULE_NOT_FOUND';
/******/ 			throw e;
/******/ 		}
/******/ 		__webpack_modules__[moduleId](module, module.exports, __webpack_require__);
/******/ 	
/******/ 		// Return the exports of the module
/******/ 		return module.exports;
/******/ 	}
/******/ 	
/************************************************************************/
/******/ 	/* webpack/runtime/compat get default export */
/******/ 	(() => {
/******/ 		// getDefaultExport function for compatibility with non-harmony modules
/******/ 		__webpack_require__.n = (module) => {
/******/ 			var getter = module && module.__esModule ?
/******/ 				() => (module['default']) :
/******/ 				() => (module);
/******/ 			__webpack_require__.d(getter, { a: getter });
/******/ 			return getter;
/******/ 		};
/******/ 	})();
/******/ 	
/******/ 	/* webpack/runtime/define property getters */
/******/ 	(() => {
/******/ 		// define getter functions for harmony exports
/******/ 		__webpack_require__.d = (exports, definition) => {
/******/ 			for(var key in definition) {
/******/ 				if(__webpack_require__.o(definition, key) && !__webpack_require__.o(exports, key)) {
/******/ 					Object.defineProperty(exports, key, { enumerable: true, get: definition[key] });
/******/ 				}
/******/ 			}
/******/ 		};
/******/ 	})();
/******/ 	
/******/ 	/* webpack/runtime/hasOwnProperty shorthand */
/******/ 	(() => {
/******/ 		__webpack_require__.o = (obj, prop) => (Object.prototype.hasOwnProperty.call(obj, prop))
/******/ 	})();
/******/ 	
/******/ 	/* webpack/runtime/make namespace object */
/******/ 	(() => {
/******/ 		// define __esModule on exports
/******/ 		__webpack_require__.r = (exports) => {
/******/ 			if(typeof Symbol !== 'undefined' && Symbol.toStringTag) {
/******/ 				Object.defineProperty(exports, Symbol.toStringTag, { value: 'Module' });
/******/ 			}
/******/ 			Object.defineProperty(exports, '__esModule', { value: true });
/******/ 		};
/******/ 	})();
/******/ 	
/************************************************************************/
var __webpack_exports__ = {};
// This entry needs to be wrapped in an IIFE because it needs to be isolated against other modules in the chunk.
(() => {
/*!*********************************************!*\
  !*** ./src/scripts/slider-editor/index.tsx ***!
  \*********************************************/
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _wordpress_element__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! @wordpress/element */ "@wordpress/element");
/* harmony import */ var _wordpress_element__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_wordpress_element__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _components_App__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__(/*! ./components/App */ "./src/scripts/slider-editor/components/App.tsx");
/**
 * Entry point: mounts the slider editor into its meta box with the data PHP printed as inert JSON.
 */



/**
 * Read the editor data and mount the editor.
 */
function mount() {
  var root = document.getElementById('bsfw-slider-settings-root');
  var source = document.getElementById('bsfw-slider-settings-data');
  if (!root || !source) {
    return;
  }
  var data = JSON.parse(source.textContent || '{}');
  if (!data || !data.schema || !data.tabs) {
    return;
  }
  var node = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createElement)(_components_App__WEBPACK_IMPORTED_MODULE_1__.App, {
    data: data
  });
  if (typeof _wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createRoot === 'function') {
    _wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createRoot(root).render(node);
  } else {
    _wordpress_element__WEBPACK_IMPORTED_MODULE_0__.render(node, root);
  }
}
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', mount);
} else {
  mount();
}
})();

/******/ })()
;
//# sourceMappingURL=slider-editor.js.map