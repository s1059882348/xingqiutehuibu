// components/navtopbar/index.js
const app = getApp()
Component({
  properties: {
    navbardata: { //navbarData   由父页面传递的数据，变量名字自命名
      type: Object,
    },
    isCustom:{
      type: Boolean,
      value: true
    }
  },
  data: {
    //默认值  默认显示左上角
    navbarData: {
      showCapsule: 1
    },
    statusBarHeight: app.globalData.statusBarHeight,
    titleBarHeight: app.globalData.titleBarHeight,
  },
  attached: function() {
    // 获取是否是通过分享进入的小程序
    this.setData({
      share: app.globalData.share,
    })
  },
  methods: {
    // 返回上一页面
    _navback() {
      wx.navigateBack({
        fail:() => {
          wx.switchTab({
            url: '/pages/index/index',
          })
        }
      })
    },
    //返回到首页
    _backhome() {
      wx.switchTab({
        url: '/pages/index/index',
      })
    }
  }
})