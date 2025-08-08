// pages/index/detail/index.js
var netUtil = require("../../../utils/netUtil.js");
const app = getApp()
Page({

  /**
   * 页面的初始数据
   */
  data: {
    statusHeight: app.globalData.statusBarHeight,
    header: {
      title: '商家详情',
    },
    type: 1,// 1美团 2饿了么
    swiperList: [],
    entry: 1, // 详情进入的
    detail:{},
    longitude: '',
    latitude: '',
    activity_id: '',
    setting: {},
    showLeft: false,
    showRight: false,
    showMore: false
  },
  showLeftFun() {
    this.setData({
      showLeft: !this.data.showLeft
    })
  },
  showRightFun() {
    this.setData({
      showRight: !this.data.showRight
    })
  },
  showMoreFun() {
    this.setData({
      showMore: true
    })
  },
  hideMoreFun() {
    this.setData({
      showMore: false
    })
  },
  /**
   * 生命周期函数--监听页面加载
   */
  onLoad: function (options) {
    var scene = decodeURIComponent(options.scene);
    if(scene != 'undefined'){
      var scenearr = scene.split('-');
      options.type = scenearr[0];
      options.activity_id = scenearr[1];
      options.entry = 1;
    }

    let location = wx.getStorageSync('locationObj')
    let settingData = wx.getStorageSync("settingData")
    
    this.setData({
      type: options.type - 0,
      entry: options.entry - 0,
      activity_id: options.activity_id - 0,
      longitude: location.longitude,
      latitude: location.latitude,
      setting: settingData
    })
    // this.getData()
  },
  pingjian() {
    let settingData = wx.getStorageSync("settingData")
    if (settingData.pingjian_image){
      wx.previewImage({
        current: settingData.pingjian_image,
        urls: [settingData.pingjian_image],
      })
    }else{
      wx.showToast({
        title: '暂无图片',
        icon:'none'
      })
    }
  },
  getData() {
    netUtil.postRequest("index/detail", {
      activity_id: this.data.activity_id,
      lng: this.data.longitude,
      lat: this.data.latitude,
    }).then(res => {
      console.log(res)
      res.data.special_content = res.data.special_content ? res.data.special_content.replace(/\<img/gi, '<img class="rich-img" '):''
      this.setData({
        detail: res.data,
        type: res.data.type,
      })
    })
  },
  getOrder() {
    let that = this
    wx.showModal({
      title: '提示',
      content: '请在抢单后15分钟内上传订单图，否则视为自动放弃, 确认抢单?',
      success(res) {
        if (res.confirm) {
          netUtil.postRequest("index/handOrder", {
            activity_id: that.data.activity_id
          }).then(res => {
            wx.showToast({
              title: '抢单成功',
            })
            setTimeout(() => {
              that.getData()
            }, 1000)
          })
        } else if (res.cancel) {
        }
      }
    })
  },
  giveUpOrder() {
    let that = this
    wx.showModal({
      title: '提示',
      content: '确认要放弃抢单?',
      success(res) {
        if (res.confirm) {
          netUtil.postRequest("index/giveUpOrder", {
            order_id: that.data.detail.order_id
          }).then(res => {
            wx.showToast({
              title: '放弃成功',
            })
            setTimeout(()=>{
              that.getData()
            },1000)
          })
        } else if (res.cancel) {
        }
      }
    })
  },
  goToUpload() {
    wx.navigateTo({
      url: '/pages/index/upload/index?order_id=' + this.data.detail.order_id + '&order_sn=' + this.data.detail.order_sn + '&type=' + this.data.detail.type,
    })
  },
  goToUpload2() {
    wx.navigateTo({
      url: '/pages/index/uploadPing/index?order_id=' + this.data.detail.order_id+'&type=' + this.data.detail.type,
    })
  },
  onClickLeft() {
    wx.switchTab({
      url: '/pages/index/index',
    })
  },

  /**
   * 生命周期函数--监听页面初次渲染完成
   */
  onReady: function () {

  },

  /**
   * 生命周期函数--监听页面显示
   */
  onShow: function () {
    this.getData()
    let token = wx.getStorageSync('token')
    if(!token) {
      wx.showToast({
        title: '请您先登录',
      })
      setTimeout(() => {
        wx.switchTab({
          url: '/pages/user/index',
        })
      }, 1000)
    }
  },

  /**
   * 生命周期函数--监听页面隐藏
   */
  onHide: function () {

  },

  /**
   * 生命周期函数--监听页面卸载
   */
  onUnload: function () {

  },

  /**
   * 页面相关事件处理函数--监听用户下拉动作
   */
  onPullDownRefresh: function () {

  },

  /**
   * 页面上拉触底事件的处理函数
   */
  onReachBottom: function () {

  },

  /**
   * 用户点击右上角分享
   */
  onShareAppMessage: function (res) {
    let userInfo = wx.getStorageSync("userInfo")
    let url = 'pages/index/detail/index?type=' + this.data.detail.type + '&entry=' + 1 +'&activity_id='+ this.data.detail.activity_id
    if (userInfo.userid) {
      url = url + "&user_id=" + userInfo.userid
    }
    if (res.from === 'button') {
      console.log(res.target)
    }
    return {
      title: "星球特惠部小程序",
      path: url,
      success: function (res) {
        console.log('成功', res)
      }
    }
  },
})